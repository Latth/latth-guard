<?php

/*
 * Uygulamaya özel ayarlar. Hepsi .env dosyasından değiştirilir; açıklamalar docs/configuration.md içindedir.
 */

$list = fn (string $value): array => array_values(array_filter(array_map('trim', explode(',', $value))));

return [

    // Boşsa hazır logo ve APP_NAME kullanılır
    'logo_url' => env('GUARD_LOGO_URL'),

    // Alt bilgideki telif satırının bağlantısı; boşsa düz metin
    'footer_url' => env('GUARD_FOOTER_URL'),

    // Ana alan adı. {slug}.<ana alan adı> mağaza sayfasını açar. Boşsa APP_URL'deki ad.
    'main_domain' => strtolower(env('MAIN_DOMAIN') ?: (string) parse_url((string) env('APP_URL', 'http://localhost'), PHP_URL_HOST)),

    // Uygulamayla gelen diller; her birinin lang/<kod>.json dosyası olmalı. Diğerleri panelde eklenir.
    'locales' => [
        'en' => 'English',
        'tr' => 'Türkçe',
        'de' => 'Deutsch',
        'fr' => 'Français',
        'es' => 'Español',
        'pt' => 'Português',
        'it' => 'Italiano',
        'ru' => 'Русский',
        'ar' => 'العربية',
        'zh' => '简体中文',
    ],

    // app.locale seçili dile göre değişir; burada ayardaki dil kalır
    'default_locale' => env('APP_LOCALE', 'en'),

    // X-Forwarded-* başlıklarına güvenilen proxy'ler (IP/CIDR listesi). Boş = hiçbiri, * = hepsi.
    'trusted_proxies' => env('TRUSTED_PROXIES') === '*' ? '*' : $list((string) env('TRUSTED_PROXIES', '')),

    'login_code' => [
        'minutes' => max(1, (int) env('GUARD_LOGIN_CODE_MINUTES', 3)),
    ],

    'mailbox' => [
        // Giriş kodu aranırken bakılan süre; Ubisoft kodu 4 dakikada geçersiz olduğu için ona daha kısa bakılır
        'window_minutes' => max(1, (int) env('GUARD_MAILBOX_WINDOW_MINUTES', 15)),

        'timeout' => max(5, (int) env('GUARD_MAILBOX_TIMEOUT', 20)),

        // Yalnızca kendinden imzalı sertifikalı bir posta sunucusu için kapatın
        'validate_cert' => (bool) env('GUARD_MAILBOX_VALIDATE_CERT', true),

        // Outlook ve Hotmail için Microsoft uygulama kimliği (Application client ID). Boşsa bu kutular kullanılamaz.
        'microsoft_client_id' => env('GUARD_MICROSOFT_CLIENT_ID'),

        // E-posta alan adı => IMAP sunucusu. Bilinen sağlayıcılar app/Utils/MailServer.php içindedir.
        // Ekleme veya değiştirme: GUARD_IMAP_HOSTS="example.com=imap.example.com,foo.net=mail.foo.net"
        'hosts' => collect($list((string) env('GUARD_IMAP_HOSTS', '')))
            ->filter(fn ($pair) => str_contains($pair, '='))
            ->mapWithKeys(function ($pair) {
                [$domain, $host] = explode('=', $pair, 2);

                return [strtolower(trim($domain)) => trim($host)];
            })
            ->all(),
    ],

];
