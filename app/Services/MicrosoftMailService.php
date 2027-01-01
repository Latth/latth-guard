<?php

namespace App\Services;

use App\Exceptions\KeyException;
use App\Models\Mailbox;
use App\Models\Store;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Outlook ve Hotmail posta kutuları. Microsoft IMAP'te şifre kabul etmediği için mağaza kutuyu bir kez
 * Microsoft'un sayfasında bağlar (cihaz kodu akışı); postalar Microsoft Graph ile okunur.
 */
class MicrosoftMailService
{
    private const LOGIN = 'https://login.microsoftonline.com/common/oauth2/v2.0/';

    private const GRAPH = 'https://graph.microsoft.com/v1.0/me';

    // Yalnızca okuma izni istenir
    private const SCOPE = 'offline_access https://graph.microsoft.com/User.Read https://graph.microsoft.com/Mail.Read';

    public function enabled(): bool
    {
        return (bool) config('guard.mailbox.microsoft_client_id');
    }

    /**
     * Mağazanın Microsoft'un sayfasında yazacağı kodu ister.
     *
     * @return array{device_code: string, user_code: string, verification_uri: string, expires_in: int, interval: int}
     */
    public function requestCode(): array
    {
        $response = $this->login('devicecode', ['scope' => self::SCOPE]);

        if ($response->failed()) {
            throw $this->error($response);
        }

        return [
            'device_code' => (string) $response->json('device_code'),
            'user_code' => (string) $response->json('user_code'),
            'verification_uri' => (string) $response->json('verification_uri'),
            'expires_in' => (int) $response->json('expires_in', 900),
            'interval' => max(5, (int) $response->json('interval', 5)),
        ];
    }

    /** Kod onaylandıysa kutuyu bağlar. Sonuç: pending, connected, declined veya expired. */
    public function connect(Mailbox $mailbox, string $deviceCode): string
    {
        $response = $this->login('token', [
            'grant_type' => 'urn:ietf:params:oauth:grant-type:device_code',
            'device_code' => $deviceCode,
        ]);

        if ($response->failed()) {
            return match ($response->json('error')) {
                'authorization_pending', 'slow_down' => 'pending',
                'authorization_declined' => 'declined',
                'expired_token', 'bad_verification_code' => 'expired',
                default => throw $this->error($response),
            };
        }

        $me = Http::withToken($response->json('access_token'))->timeout(10)
            ->get(self::GRAPH, ['$select' => 'mail,userPrincipalName'])->throw();

        $mailbox->forceFill([
            'address' => $me->json('mail') ?: $me->json('userPrincipalName'),
            'token' => $response->json('refresh_token') ?? throw new RuntimeException('Microsoft did not send a refresh token.'),
            'token_at' => now(),
        ])->save();

        return 'connected';
    }

    /**
     * Gönderenin $since'ten sonraki postaları, yeniden eskiye.
     *
     * @return iterable<array{type: ?string, to: list<string>, text: string, html: string}>
     */
    public function mails(Mailbox $mailbox, string $sender, Carbon $since): iterable
    {
        // Postanın türünü gösteren izler ayıklanmasın diye HTML olduğu gibi istenir; hiçbir sayfada gösterilmez
        $graph = Http::withToken($this->accessToken($mailbox))->withHeaders(['Prefer' => 'outlook.allow-unsafe-html'])->timeout(10);

        // Graph, sıralanan alanın filtrede de ilk sırada olmasını ister
        $ids = $graph->get(self::GRAPH.'/mailFolders/inbox/messages', [
            '$filter' => 'receivedDateTime ge '.$since->clone()->utc()->format('Y-m-d\TH:i:s\Z')." and from/emailAddress/address eq '{$sender}'",
            '$orderby' => 'receivedDateTime desc',
            '$select' => 'id',
            '$top' => 10,
        ])->throw()->json('value.*.id');

        foreach ($ids as $id) {
            // Başlıklar listede gelmez; her posta ayrıca istenir
            $mail = $graph->get(self::GRAPH.'/messages/'.rawurlencode($id), ['$select' => 'internetMessageHeaders,toRecipients,body'])->throw();
            $headers = $mail->json('internetMessageHeaders');
            $type = collect($headers)->first(fn ($header) => strcasecmp($header['name'] ?? '', 'X-Steam-Message-Type') === 0);

            // Gövde HTML istenir: düz metne çevrilirse hesap kurtarma bağlantıları kaybolabilir
            yield [
                'type' => is_array($headers) ? (string) ($type['value'] ?? '') : null,
                'to' => array_map('strtolower', array_filter($mail->json('toRecipients.*.emailAddress.address') ?? [])),
                'text' => '',
                'html' => (string) $mail->json('body.content'),
            ];
        }
    }

    /** Microsoft 90 gün kullanılmayan bağlantıyı keser; uzun süredir kullanılmayanlar yenilenir. */
    public function keepAlive(Store $store): void
    {
        if (! $this->enabled()) {
            return;
        }

        $store->mailboxes()->whereNotNull('token')->where('token_at', '<', now()->subDays(30))
            ->orderBy('token_at')->limit(5)->get()
            ->each(fn (Mailbox $mailbox) => rescue(fn () => $this->accessToken($mailbox)));
    }

    private function accessToken(Mailbox $mailbox): string
    {
        $token = $mailbox->token;

        if (! $this->enabled() || ! $token) {
            throw $this->notConnected();
        }

        $response = $this->login('token', ['grant_type' => 'refresh_token', 'refresh_token' => $token, 'scope' => self::SCOPE]);

        if ($response->json('error') === 'invalid_grant') {
            // İzin geri alınmış ya da süresi dolmuş; mağaza bu arada yeniden bağlamadıysa kopmuş sayılır
            if ($mailbox->fresh()?->token === $token) {
                $mailbox->forceFill(['token' => null])->save();
            }

            throw $this->notConnected();
        }

        if ($response->failed()) {
            throw $this->error($response);
        }

        // Her kullanımda yenisi gelir, 90 gün baştan başlar
        $mailbox->forceFill(['token' => $response->json('refresh_token') ?? $token, 'token_at' => now()])->save();

        return (string) $response->json('access_token');
    }

    private function login(string $path, array $data): Response
    {
        return Http::asForm()->timeout(10)->post(self::LOGIN.$path, ['client_id' => config('guard.mailbox.microsoft_client_id'), ...$data]);
    }

    private function notConnected(): KeyException
    {
        return new KeyException('Codes cannot be read from the mailbox of this account. Contact your seller.');
    }

    /** Yanıtın tamamı değil, yalnızca hata kodu ve ilk satırı kayda geçer. */
    private function error(Response $response): RuntimeException
    {
        return new RuntimeException('Microsoft sign-in failed: '.$response->json('error', $response->status()).' '.strtok((string) $response->json('error_description'), "\r\n"));
    }
}
