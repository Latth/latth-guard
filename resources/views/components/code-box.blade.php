{{-- Giriş kodu kutusu. login: main veya linked; type: email (postadan) veya totp (2FA uygulaması) --}}
@props(['login', 'type', 'slotModel', 'licenseKey', 'platform'])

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
@endphp

<section class="split-card" x-data="codeBox({{ Js::from($options) }})">
    <div class="split-body">
        <div x-show="!code" class="flex flex-col items-start gap-4">
            <h2 class="display text-[clamp(24px,3vw,30px)]">{{ $isEmail ? __('Is :platform asking for a code?', ['platform' => $platform]) : __('Is :platform asking for a 2FA code?', ['platform' => $platform]) }}</h2>
            <p class="max-w-[520px] text-muted">{{ $isEmail
                ? __('Try to sign in first. When the code screen appears, press the button. The code comes by email, so it can take up to a minute.')
                : __('Press the button when the launcher asks for a code. It appears at once and works for about 30 seconds.') }}</p>
            <p x-show="left === 0" x-cloak class="font-[680] text-coral">{{ __('All codes of this login have been used. Contact your seller.') }}</p>
            <button type="button" class="btn btn-primary btn-lg" @click="getCode" :disabled="loading || remaining > 0 || left === 0">
                <x-icon name="shield" /><span x-text="loading ? @js(__('Looking for the code…')) : @js(__('Get the code'))">{{ __('Get the code') }}</span>
            </button>
        </div>
        <div x-show="code" x-cloak class="flex flex-col items-start gap-2.5">
            <h2 class="font-[650] text-muted">{{ $isEmail ? __('Your login code') : __('Your 2FA code') }}</h2>
            <output class="font-mono text-[clamp(46px,8vw,88px)] leading-none font-bold tracking-wide text-brass" x-text="code"></output>
            <div class="mt-2 flex flex-wrap items-center gap-3">
                <button type="button" class="btn btn-primary btn-lg" @click="copy"><x-icon name="copy" /><span x-text="copied ? @js(__('Copied')) : @js(__('Copy the code'))"></span></button>
                <button type="button" class="btn btn-lg" @click="code = ''">{{ __('Close') }}</button>
            </div>
        </div>
        <p x-show="error" x-cloak x-text="error" role="alert" class="mt-4 font-[680] text-coral"></p>
    </div>
    <div class="split-side" @if(! $licenseKey->refresh_get_time && ! $licenseKey->max_codes) x-show="remaining > 0" x-cloak @endif>
        <div>
            <div class="display text-lg">{{ __('Next code') }}</div>
            <div class="mt-2 font-mono text-[26px] font-semibold tracking-tighter" x-text="remaining > 0 ? timer : @js(__('Ready'))"></div>
        </div>
        @if($licenseKey->max_codes)
            <p class="text-[15px]">{{ __('Codes left') }}: <strong class="font-mono" x-text="left"></strong></p>
        @endif
        <p class="text-[14.5px] leading-snug text-muted">{{ $licenseKey->refresh_get_time ? __('If the code does not work, you can get a new one when the time is up.') : __('Get a code only when you are asked for one.') }}</p>
    </div>
</section>
