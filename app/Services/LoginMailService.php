<?php

namespace App\Services;

use App\Enums\LoginService;
use App\Exceptions\KeyException;
use App\Models\Account;
use App\Models\LinkedLogin;
use App\Models\Mailbox;
use App\Utils\MailServer;
use Illuminate\Support\Carbon;
use Throwable;
use Webklex\IMAP\Facades\Client;

/** Bir girişin posta kutusundan son giriş kodunu okur: Steam, Rockstar, EA, Ubisoft ve Epic Games. */
class LoginMailService
{
    // Steam'in giriş kodu değil, hesabı ele geçirmeye yarayan postaları: içindeki kod asla verilmez
    private const FORBIDDEN = ['AccountRecoveryCode', 'changepassword', 'verifyemail', 'RemovePhone', 'familyview'];

    // Kod gibi görünen beş harfli kelimeler
    private const NOT_CODES = ['STEAM', 'GUARD', 'VALVE', 'LOGIN', 'EMAIL', 'ADMIN'];

    public function __construct(private MailServer $mailServer, private MicrosoftMailService $microsoft) {}

    /** @throws KeyException Kod yoksa veya posta kutusuna ulaşılamıyorsa */
    public function latestCode(Account|LinkedLogin $login): string
    {
        $mailbox = $login->mailbox;
        $service = $login->service();
        $isMicrosoft = $mailbox && $this->mailServer->isMicrosoft($mailbox->email);

        if (! $service || ! $login->username || ! $mailbox || (! $mailbox->password && ! $isMicrosoft)) {
            throw new KeyException('Account or email information not found.', 404);
        }

        $window = min(config('guard.mailbox.window_minutes'), $service->validMinutes() ?? PHP_INT_MAX);
        $since = now()->subMinutes($window);

        try {
            $mails = $isMicrosoft
                ? $this->microsoft->mails($mailbox, $service->sender(), $since)
                : $this->imapMails($mailbox, $service, $login->username, $since);

            foreach ($mails as $mail) {
                $code = $service === LoginService::Steam
                    ? $this->steamCode($mail, $login->username)
                    : $this->numericCode($mail, $login->username, $service);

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
                : new KeyException('Could not fetch the login code. Please try again later.', 502);
        }

        throw new KeyException('No login code found in the last :minutes minutes for this account.', 404, ['minutes' => $window]);
    }

    /**
     * Servisin $since'ten sonraki postaları, yeniden eskiye.
     *
     * @return iterable<array{type: ?string, to: list<string>, text: string, html: string}>
     */
    private function imapMails(Mailbox $mailbox, LoginService $service, string $username, Carbon $since): iterable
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

            // IMAP SINCE yalnızca sunucunun saatine göre güne bakar; bir gün geniş aranır, dakika aşağıda denetlenir
            $query = $client->getFolder('INBOX')->query()->from($service->sender())->since($since->copy()->subDay());

            // Steam postada kullanıcı adını yazar, diğerleri yalnızca alıcı adresinden tanınır
            $messages = ($service === LoginService::Steam ? $query->text($username) : $query->to($username))->get();

            foreach ($messages->reverse() as $message) {
                // IMAP FROM araması adın içinde geçen adresi de bulur; adres birebir aynı olmalı
                if ($message->getDate()->toDate()->lt($since) || ! in_array(strtolower($service->sender()), $this->addresses($message->getFrom()), true)) {
                    continue;
                }

                $type = $message->getHeader()->get('x-steam-message-type');

                yield [
                    'type' => is_array($type) ? implode('', $type) : (string) $type,
                    'to' => $this->addresses($message->getTo()),
                    'text' => (string) $message->getTextBody(),
                    'html' => (string) $message->getHTMLBody(),
                ];
            }
        } finally {
            if ($client?->isConnected()) {
                $client->disconnect();
            }
        }
    }

    /** Postadaki Steam Guard kodu; posta bu hesaba ait bir giriş postası değilse null. */
    private function steamCode(array $mail, string $username): ?string
    {
        $body = $mail['text'];

        // Yalnızca HTML gönderilmişse yasaklı bağlantılar ham halde aranır
        if ($body === '') {
            $body = $this->isForbidden($mail['html']) ? '' : $this->htmlToText($mail['html']);
        }

        // Postanın türü başlıkta yazar; başlıkları okunamayan posta (null) giriş postası sayılamaz
        if ($mail['type'] === null || stripos($mail['type'], 'AccountRecovery') !== false || ! $this->mentions($body, $username) || $this->isForbidden($body)) {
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
     * Rockstar, EA, Ubisoft ve Epic postasındaki kod: kendi satırında tek başına duran 6 haneli sayı.
     * Bu postalarda hesabın adı yazmaz; aynı kutuyu kullanan hesaplar alıcı adresinden ayırt edilir.
     */
    private function numericCode(array $mail, string $email, LoginService $service): ?string
    {
        if (! in_array(strtolower($email), $mail['to'], true) || ($service->marker() && ! preg_match($service->marker(), $mail['html']))) {
            return null;
        }

        $body = $mail['text'] !== '' ? $mail['text'] : $this->htmlToText($mail['html']);

        // Önizleme metnini dolduran görünmez karakterler kodun yanında durabilir
        $body = preg_replace('/[\x{00A0}\x{034F}\x{200B}-\x{200F}\x{FEFF}]/u', ' ', $body) ?? $body;

        return preg_match('/^\s*(\d{6})\s*$/m', $body, $match) ? $match[1] : null;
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
        $html = preg_replace(['#<(style|script|head)\b.*?</\1>#is', '/<!--.*?-->/s'], '', $html);

        return html_entity_decode(strip_tags(preg_replace('#<(br|/p|/div|/td|/tr|/h\d)\b[^>]*>#i', "\n", $html)));
    }

    /** @return list<string> */
    private function addresses(object $attribute): array
    {
        return array_map(fn ($address) => strtolower($address->mail), array_values($attribute->all()));
    }
}
