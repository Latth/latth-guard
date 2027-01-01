<?php

namespace App\Utils;

/** E-posta adresinden IMAP sunucusunu bulur. */
class MailServer
{
    /** Sunucu => bu sunucuyu kullanan alan adları */
    private const PROVIDERS = [
        'imap.gmail.com' => ['gmail.com', 'googlemail.com'],
        'imap.mail.yahoo.com' => ['yahoo.com', 'yahoo.com.tr', 'yahoo.co.uk', 'yahoo.de', 'yahoo.fr', 'ymail.com', 'rocketmail.com'],
        'imap.aol.com' => ['aol.com'],
        'imap.mail.me.com' => ['icloud.com', 'me.com', 'mac.com'],
        'imap.yandex.com' => ['yandex.com', 'yandex.com.tr', 'yandex.ru', 'yandex.kz', 'yandex.by', 'ya.ru'],
        'imap.mail.ru' => ['mail.ru', 'inbox.ru', 'list.ru', 'bk.ru', 'internet.ru', 'xmail.ru'],
        'imap.rambler.ru' => ['rambler.ru', 'lenta.ru', 'ro.ru', 'myrambler.ru', 'autorambler.ru'],
        'imap.gmx.com' => ['gmx.com', 'gmx.us'],
        'imap.gmx.net' => ['gmx.net', 'gmx.de', 'gmx.at', 'gmx.ch'],
        'imap.web.de' => ['web.de'],
        'imap.mail.com' => ['mail.com', 'email.com'],
        'imap.zoho.com' => ['zoho.com', 'zohomail.com'],
        'imap.zoho.eu' => ['zoho.eu', 'zohomail.eu'],
        'imap.fastmail.com' => ['fastmail.com', 'fastmail.fm'],
        'imap.firstmail.ltd' => ['firstmail.ltd'],
        'imap.notletters.com' => ['notletters.com'],
        'imap.mailbox.org' => ['mailbox.org'],
        'posteo.de' => ['posteo.de', 'posteo.net'],
        'secureimap.t-online.de' => ['t-online.de'],
        'imap.seznam.cz' => ['seznam.cz', 'email.cz'],
        'imap.wp.pl' => ['wp.pl'],
        'poczta.o2.pl' => ['o2.pl'],
        'imap.poczta.onet.pl' => ['onet.pl', 'op.pl'],
        'poczta.interia.pl' => ['interia.pl'],
        'imap.orange.fr' => ['orange.fr'],
        'imap.free.fr' => ['free.fr'],
        'imap.laposte.net' => ['laposte.net'],
        'imapmail.libero.it' => ['libero.it'],
        'imap.ukr.net' => ['ukr.net'],
        'imap.comcast.net' => ['comcast.net'],
        'imap.qq.com' => ['qq.com'],
        'imap.naver.com' => ['naver.com'],
    ];

    /** Kendi alan adını kullanan postalar: MX kaydının sonu => sunucu */
    private const MX = [
        'google.com' => 'imap.gmail.com',
        'googlemail.com' => 'imap.gmail.com',
        'mx-aol.mail.gm0.yahoodns.net' => 'imap.aol.com',
        'yahoodns.net' => 'imap.mail.yahoo.com',
        'mail.yahoo.com' => 'imap.mail.yahoo.com',
        'icloud.com' => 'imap.mail.me.com',
        'yandex.net' => 'imap.yandex.com',
        'yandex.ru' => 'imap.yandex.com',
        'mail.ru' => 'imap.mail.ru',
        'zoho.com' => 'imappro.zoho.com',
        'zoho.eu' => 'imappro.zoho.eu',
        'messagingengine.com' => 'imap.fastmail.com',
        'firstmail.ltd' => 'imap.firstmail.ltd',
        'notletters.com' => 'imap.notletters.com',
        'hostinger.com' => 'imap.hostinger.com',
        'titan.email' => 'imap.titan.email',
        'privateemail.com' => 'mail.privateemail.com',
        'secureserver.net' => 'imap.secureserver.net',
        'migadu.com' => 'imap.migadu.com',
        'mailbox.org' => 'imap.mailbox.org',
        'ionos.com' => 'imap.ionos.com',
        'kundenserver.de' => 'imap.ionos.de',
        'mail.ovh.net' => 'ssl0.ovh.net',
    ];

    /** IMAP'te şifreyle girişe izin vermeyen sağlayıcılar: Microsoft ve Proton */
    private const UNSUPPORTED = [
        'outlook.com', 'outlook.com.tr', 'hotmail.com', 'hotmail.com.tr', 'hotmail.co.uk', 'live.com', 'msn.com', 'windowslive.com',
        'proton.me', 'protonmail.com', 'pm.me',
    ];

    private const UNSUPPORTED_MX = ['protection.outlook.com', 'mx.microsoft', 'protonmail.ch'];

    /** IMAP sunucusu; sağlayıcı şifreyle girişe izin vermiyorsa null. */
    public function for(string $email): ?string
    {
        $domain = strtolower(substr((string) strrchr($email, '@'), 1));

        // Yöneticinin .env'de yazdığı her şeyin önündedir
        if ($host = config('guard.mailbox.hosts')[$domain] ?? null) {
            return $host;
        }

        foreach (self::PROVIDERS as $host => $domains) {
            if (in_array($domain, $domains, true)) {
                return $host;
            }
        }

        if (in_array($domain, self::UNSUPPORTED, true)) {
            return null;
        }

        foreach ($this->mxRecords($domain) as $record) {
            $ends = fn (string $suffix): bool => str_ends_with('.'.strtolower($record), '.'.$suffix);

            if (array_filter(self::UNSUPPORTED_MX, $ends)) {
                return null;
            }

            foreach (self::MX as $suffix => $host) {
                if ($ends($suffix)) {
                    return $host;
                }
            }
        }

        return 'mail.'.$domain;
    }

    /** @return string[] */
    protected function mxRecords(string $domain): array
    {
        // DNS yanıt vermezse uyarı üretir; o durumda mail.<alan adı> denenir
        return array_column(@dns_get_record($domain.'.', DNS_MX) ?: [], 'target');
    }
}
