<?php

/*
 * Uygulamaya özel ayarlar. Hepsi .env dosyasından değiştirilir; açıklamalar docs/configuration.md içindedir.
 */

$list = fn (string $value): array => array_values(array_filter(array_map('trim', explode(',', $value))));

return [

    // Boşsa hazır bilet logosu ve APP_NAME kullanılır
    'logo_url' => env('GUARD_LOGO_URL'),

    // Alt bilgideki telif satırının bağlantısı; boşsa düz metin
    'footer_url' => env('GUARD_FOOTER_URL'),

    // Ana alan adı. {slug}.<ana alan adı> mağaza sayfasını açar. Boşsa APP_URL'deki ad.
    'main_domain' => strtolower(env('MAIN_DOMAIN') ?: (string) parse_url((string) env('APP_URL', 'http://localhost'), PHP_URL_HOST)),

    // Dil menüsündeki diller; her birinin lang/<kod>.json dosyası olmalı
    'locales' => ['en' => 'English', 'tr' => 'Türkçe'],

    // X-Forwarded-* başlıklarına güvenilen proxy'ler (IP/CIDR listesi). Boş = hiçbiri, * = hepsi.
    'trusted_proxies' => env('TRUSTED_PROXIES') === '*' ? '*' : $list((string) env('TRUSTED_PROXIES', '')),

    'login_code' => [
        'minutes' => max(1, (int) env('GUARD_LOGIN_CODE_MINUTES', 3)),
    ],

    'mailbox' => [
        // Steam Guard kodu aranırken bakılan süre
        'window_minutes' => max(1, (int) env('GUARD_MAILBOX_WINDOW_MINUTES', 15)),

        'timeout' => max(5, (int) env('GUARD_MAILBOX_TIMEOUT', 20)),

        // Yalnızca kendinden imzalı sertifikalı bir posta sunucusu için kapatın
        'validate_cert' => (bool) env('GUARD_MAILBOX_VALIDATE_CERT', true),

        // E-posta alan adı => IMAP sunucusu. Listede yoksa mail.<alan adı> denenir.
        // Ekleme: GUARD_IMAP_HOSTS="example.com=imap.example.com,foo.net=mail.foo.net"
        'hosts' => collect($list((string) env('GUARD_IMAP_HOSTS', '')))
            ->filter(fn ($pair) => str_contains($pair, '='))
            ->mapWithKeys(function ($pair) {
                [$domain, $host] = explode('=', $pair, 2);

                return [strtolower(trim($domain)) => trim($host)];
            })
            ->all() + [
                'gmail.com' => 'imap.gmail.com',
                'hotmail.com' => 'outlook.office365.com',
                'outlook.com' => 'outlook.office365.com',
                'yahoo.com' => 'imap.mail.yahoo.com',
                'yandex.com' => 'imap.yandex.com',
                'mail.ru' => 'imap.mail.ru',
                'rambler.ru' => 'imap.rambler.ru',
            ],
    ],

];
