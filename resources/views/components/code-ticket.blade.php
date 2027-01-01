{{-- Giriş kodu bileti. type: guard (e-postadan) veya totp (2FA) --}}
@props(['type', 'slotModel', 'licenseKey', 'platform'])

@php
    $isGuard = $type === 'guard';
    $options = [
        'url' => route($isGuard ? 'customer.get-steam-guard' : 'customer.get-rockstar-code'),
        'key' => $licenseKey->use_key,
        'slot' => $slotModel->id,
        'wait' => $isGuard ? $slotModel->secondsUntilGuardCode() : $slotModel->secondsUntilRockstarCode(),
        'messages' => [
            'expired' => __('This page is out of date. Reload it and try again.'),
            'tooMany' => __('Too many requests. Wait a minute and try again.'),
            'failed' => __('Could not get the code. Try again in a minute.'),
        ],
    ];
@endphp

<section class="ticket" x-data="codeTicket({{ Js::from($options) }})">
    <div class="ticket-body">
        <div x-show="!code" class="flex flex-col items-start gap-4">
            <h2 class="display text-[clamp(24px,3vw,30px)]">{{ $isGuard ? __('Is :platform asking for a code?', ['platform' => $platform]) : __('Need a 2FA code?') }}</h2>
            <p class="max-w-[460px] font-[530]">{{ $isGuard
                ? __('Try to sign in first. When the code screen appears, press the button. The code comes by email, so it can take up to a minute.')
                : __('Press the button when the launcher asks for a code. It appears at once and works for about 30 seconds.') }}</p>
            <button type="button" class="btn btn-ink btn-lg" @click="getCode" :disabled="loading || remaining > 0">
                <x-icon name="shield" /><span x-text="loading ? @js(__('Looking for the code…')) : @js(__('Get the code'))">{{ __('Get the code') }}</span>
            </button>
        </div>
        <div x-show="code" x-cloak class="flex flex-col items-start gap-2.5">
            <h2 class="font-[680]">{{ $isGuard ? __('Your login code') : __('Your 2FA code') }}</h2>
            <output class="font-mono text-[clamp(46px,8vw,88px)] leading-none font-bold tracking-wide" x-text="code"></output>
            <div class="mt-2 flex flex-wrap items-center gap-3">
                <button type="button" class="btn btn-ink btn-lg" @click="copy"><x-icon name="copy" /><span x-text="copied ? @js(__('Copied')) : @js(__('Copy the code'))"></span></button>
                <button type="button" class="min-h-[50px] px-4 font-[680] underline underline-offset-4" @click="code = ''">{{ __('Close') }}</button>
            </div>
        </div>
        <p x-show="error" x-cloak x-text="error" role="alert" class="mt-4 font-[680] text-[#7a1408]"></p>
    </div>
    <div class="ticket-stub" @if(! $licenseKey->refresh_get_time) x-show="remaining > 0" x-cloak @endif>
        <div>
            <div class="display text-lg">{{ __('Next code') }}</div>
            <div class="mt-2 font-mono text-[26px] font-semibold tracking-tighter" x-text="remaining > 0 ? timer : @js(__('Ready'))"></div>
        </div>
        <p class="text-[14.5px] leading-snug font-[550]">{{ __('If the code does not work, you can get a new one when the time is up.') }}</p>
    </div>
</section>
