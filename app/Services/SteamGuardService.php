<?php

namespace App\Services;

use App\Exceptions\KeyException;
use App\Models\Account;
use App\Models\Mailbox;
use App\Utils\MailServer;
use Illuminate\Support\Carbon;
use Throwable;
use Webklex\IMAP\Facades\Client;

/** Hesabın posta kutusundan son Steam Guard giriş kodunu okur. */
class SteamGuardService
{
    private const SENDER = 'noreply@steampowered.com';

    // Giriş kodu değil, hesabı ele geçirmeye yarayan postalar: içindeki kod asla verilmez
    private const FORBIDDEN = ['AccountRecoveryCode', 'changepassword', 'verifyemail', 'RemovePhone', 'familyview'];

    // Kod gibi görünen beş harfli kelimeler
    private const NOT_CODES = ['STEAM', 'GUARD', 'VALVE', 'LOGIN', 'EMAIL', 'ADMIN'];

    public function __construct(private MailServer $mailServer, private MicrosoftMailService $microsoft) {}

    /** @throws KeyException Kod yoksa veya posta kutusuna ulaşılamıyorsa */
    public function latestCode(Account $account): string
    {
        $mailbox = $account->mailbox;
        $isMicrosoft = $mailbox && $this->mailServer->isMicrosoft($mailbox->email);

        if (! $mailbox || (! $mailbox->password && ! $isMicrosoft)) {
            throw new KeyException('Account or email information not found.', 404);
        }

        $window = config('guard.mailbox.window_minutes');
        $since = now()->subMinutes($window);

        try {
            $mails = $isMicrosoft ? $this->microsoft->mails($mailbox, self::SENDER, $since) : $this->imapMails($mailbox, $account->username, $since);

            foreach ($mails as ['type' => $type, 'text' => $text, 'html' => $html]) {
                // Yalnızca HTML gönderilmişse yasaklı bağlantılar ham halde aranır
                if ($text === '') {
                    $text = $this->isForbidden($html) ? '' : $this->htmlToText($html);
                }

                $code = $this->extractCode($text, $account->username, $type);

                if ($code !== null) {
                    return $code;
                }
            }
        } catch (KeyException $e) {
            throw $e;
        } catch (Throwable $e) {
            report($e);

            throw preg_match('/timeout|timed out|connection/i', $e->getMessage())
                ? new KeyException('The mail server is not responding.', 504)
                : new KeyException('Could not fetch the guard code. Please try again later.', 502);
        }

        throw new KeyException('No guard code found in the last :minutes minutes for this account.', 404, ['minutes' => $window]);
    }

    /**
     * Steam'in $since'ten sonraki postaları, yeniden eskiye.
     *
     * @return iterable<array{type: string, text: string, html: string}>
     */
    private function imapMails(Mailbox $mailbox, string $username, Carbon $since): iterable
    {
        $host = $this->mailServer->for($mailbox->email)
            ?? throw new KeyException('Codes cannot be read from the mailbox of this account. Contact your seller.');

        $client = null;

        try {
            $client = Client::make([
                'host' => $host,
                'port' => 993,
                'encryption' => 'ssl',
                'validate_cert' => config('guard.mailbox.validate_cert'),
                'username' => $mailbox->email,
                'password' => $mailbox->password,
                'protocol' => 'imap',
                'options' => ['timeout' => config('guard.mailbox.timeout')],
            ]);
            $client->connect();

            // IMAP SINCE yalnızca güne bakar; dakika kontrolü aşağıda yapılır
            $messages = $client->getFolder('INBOX')->query()
                ->from(self::SENDER)
                ->since($since)
                ->text($username)
                ->get();

            foreach ($messages->reverse() as $message) {
                if ($message->getDate()->toDate()->lt($since)) {
                    continue;
                }

                $type = $message->getHeader()->get('x-steam-message-type');
                $text = (string) $message->getTextBody();

                yield [
                    'type' => is_array($type) ? implode('', $type) : (string) $type,
                    'text' => $text,
                    'html' => $text === '' ? (string) $message->getHTMLBody() : '',
                ];
            }
        } finally {
            if ($client?->isConnected()) {
                $client->disconnect();
            }
        }
    }

    /** Postadaki giriş kodu; posta bu hesaba ait bir giriş postası değilse null. */
    public function extractCode(string $body, string $username, string $messageType = ''): ?string
    {
        if (stripos($messageType, 'AccountRecovery') !== false || ! $this->mentions($body, $username) || $this->isForbidden($body)) {
            return null;
        }

        // Kod postada tek başına bir satırdadır; bulunamazsa metnin içinde aranır
        foreach (['/^\s*([A-Z0-9]{5})\s*$/m', '/\b([A-Z0-9]{5})\b/'] as $pattern) {
            preg_match_all($pattern, $body, $matches);

            foreach ($matches[1] as $candidate) {
                if (! in_array($candidate, self::NOT_CODES, true) && strcasecmp($candidate, $username) !== 0) {
                    return $candidate;
                }
            }
        }

        return null;
    }

    /**
     * Posta bu hesap için mi? Aynı kutuyu kullanan hesaplar karışmasın diye ad bütün olarak aranır: "nova10"
     * ya da postada yazan "nova1@..." adresi "nova1" sayılmaz. Eski Steam adları e-posta olabilir.
     */
    private function mentions(string $body, string $username): bool
    {
        $body = str_contains($username, '@') ? $body : preg_replace('/[\w.+-]+@[\w.-]+/', ' ', $body);

        return preg_match('/(?<!\w)'.preg_quote($username, '/').'(?!\w)/i', $body) === 1;
    }

    private function isForbidden(string $body): bool
    {
        foreach (self::FORBIDDEN as $word) {
            if (stripos($body, $word) !== false) {
                return true;
            }
        }

        return false;
    }

    private function htmlToText(string $html): string
    {
        $html = preg_replace('#<(style|script|head)\b.*?</\1>#is', '', $html);

        return html_entity_decode(strip_tags(preg_replace('#<(br|/p|/div|/td|/tr|/h\d)\b[^>]*>#i', "\n", $html)));
    }
}
