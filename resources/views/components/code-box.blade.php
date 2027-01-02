{{-- Giriş kodu kutusu. login: main veya linked; type: email (postadan) veya totp (2FA uygulaması). Görünümü temadan gelir. --}}
@props(['look', 'login', 'type', 'slotModel', 'licenseKey', 'platform'])

@php
    $isEmail = $type === 'email';
    $options = [
        'url' => route('customer.get-code'),
        'form' => ['code' => $licenseKey->use_key, 'slot_id' => $slotModel->id, 'login' => $login, 'type' => $type],
        'wait' => $slotModel->secondsUntilCode($login, $type),
        'left' => $slotModel->codesLeft($login),
        'messages' => [
            'expired' => __('This page is out of date. Reload it and try again.'),
            'tooMany' => __('Too many requests. Wait a minute and try again.'),
            'failed' => __('Could not get the code. Try again in a minute.'),
        ],
    ];
    $question = $isEmail ? __('Is :platform asking for a code?', ['platform' => $platform]) : __('Is :platform asking for a 2FA code?', ['platform' => $platform]);
    $help = $isEmail
        ? __('Try to sign in first. When the code screen appears, press the button. The code comes by email, so it can take up to a minute.')
        : __('Press the button when the launcher asks for a code. It appears at once and works for about 30 seconds.');
    $codeTitle = $isEmail ? __('Your login code') : __('Your 2FA code');
    // Süre ya da sayı sınırı yoksa "yeni kod" bölümü yalnızca beklerken görünür
    $limited = $licenseKey->refresh_get_time || $licenseKey->max_codes;
    $nextHelp = $licenseKey->refresh_get_time ? __('If the code does not work, you can get a new one when the time is up.') : __('Get a code only when you are asked for one.');
@endphp

@include($look->view('code-box'))
