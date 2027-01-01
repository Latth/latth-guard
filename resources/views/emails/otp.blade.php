<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ \App\Services\LanguageService::direction(app()->getLocale()) }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Your panel login code') }}</title>
</head>

<body style="margin: 0; padding: 0; background: #0f1719; color: #edf3f1; font: 16px/1.55 Archivo, 'Segoe UI', Arial, sans-serif">
    <div style="max-width: 560px; margin: 0 auto; padding: 44px 24px">
        <p style="margin: 0 0 30px; font-size: 20px; font-weight: 700">{{ config('app.name') }}</p>
        <h1 style="margin: 0 0 10px; font-size: 32px; line-height: 1.15">{{ __('Your panel login code') }}</h1>
        <p style="margin: 0 0 24px; color: #a9babb; font-size: 17px">{{ __('Enter this code to log in to :store.', ['store' => $storeName]) }}</p>
        <div style="padding: 30px 20px; border-radius: 14px; background: #ffc845; color: #1e1704; text-align: center; font: 700 46px/1.1 'Martian Mono', Consolas, monospace; letter-spacing: 0.06em">{{ $code }}</div>
        <p style="margin: 24px 0 0">{{ trans_choice('The code works once, for :count minute.|The code works once, for :count minutes.', config('guard.login_code.minutes')) }}</p>
        <p style="margin: 8px 0 0; color: #a9babb">{{ __('If you did not ask for it, ignore this email. Never share the code.') }}</p>
        <p style="margin: 34px 0 0; padding-top: 18px; border-top: 1px solid #31464c; color: #a9babb; font-size: 14px">© {{ date('Y') }} {{ config('app.name') }}</p>
    </div>
</body>

</html>
