{{-- Bir girişin alanları. $state: account-form.js'teki giriş (main / linked), $prefix: alan adlarının başı --}}
@php
    // Eksik alanı tarayıcı göstersin: sunucudan dönen formda şifreler boş gelir
    $shown = $prefix ? 'hasLinked && ' : '';
    $byEmail = "{$shown}services[{$state}.platform] && {$state}.emailCode";
@endphp
<div class="grid items-start gap-4 sm:grid-cols-2">
    <div class="sm:col-span-2"><x-field :label="__('Platform')" :name="$prefix.'platform_name'" :options="$prefix ? ['' => __('Choose a platform')] + $platforms : $platforms" x-model="{{ $state }}.platform" x-bind:required="{{ $prefix ? 'hasLinked' : 'false' }}" /></div>
    <x-field :label="__('Username or email')" :name="$prefix.'username'" mono maxlength="255" autocomplete="off" autocapitalize="none" x-model="{{ $state }}.username" x-on:change="matchMailbox({{ $state }})" x-bind:required="{{ $prefix ? 'hasLinked && (linked.emailCode || !linked.totpCode)' : 'true' }}" />
    <x-field :label="__('Platform password')" :name="$prefix.'steam_password'" type="password" :value="$login?->password" maxlength="255" autocomplete="new-password" />
</div>

<div x-show="services[{{ $state }}.platform]" class="flex flex-col gap-4">
    <x-switch-row :name="$prefix.'email_code'" :sub="__('The code is read from the mailbox when the customer asks for it.')" x-model="{{ $state }}.emailCode" x-bind:disabled="!services[{{ $state }}.platform]">{{ __('Code sent by email') }}</x-switch-row>
    <div x-show="{{ $state }}.emailCode" x-cloak class="flex min-w-0 flex-col gap-4">
        <x-field :label="__('Mailbox')" :name="$prefix.'mailbox_id'" x-model="{{ $state }}.mailbox" x-bind:required="{{ $byEmail }}" :options="['' => __('Choose a mailbox')] + $mailboxes + ['new' => __('+ Add a new mailbox')]" />
        <div x-show="{{ $state }}.mailbox === 'new'" x-cloak class="grid items-start gap-4 sm:grid-cols-2">@include('includes.mailbox-fields', ['mailbox' => null, 'required' => "{$byEmail} && {$state}.mailbox === 'new'"])</div>
        <p x-show="services[{{ $state }}.platform] !== 'steam'" x-cloak class="hint">{{ __('Write the email address of this account above. Its codes are found by the address they are sent to.') }}</p>
    </div>
</div>
<p x-show="{{ $state }}.platform && !services[{{ $state }}.platform]" x-cloak class="hint">{{ __('Codes of this platform cannot be read from email. Use the 2FA app instead.') }}</p>

<x-switch-row :name="$prefix.'totp_code'" :sub="__('For accounts that use Google Authenticator or a similar app.')" x-model="{{ $state }}.totpCode">{{ __('Code from the 2FA app') }}</x-switch-row>
<div x-show="{{ $state }}.totpCode" x-cloak>
    <div class="grid items-start gap-3 sm:grid-cols-[1fr_auto]">
        <x-field :label="__('2FA secret key')" :name="$prefix.'totp_secret'" mono maxlength="1000" autocomplete="off" x-model="{{ $state }}.secret" x-bind:required="{{ $shown.$state }}.totpCode" :hint="__('The platform shows it while you turn 2FA on, as text and as a QR code.')" />
        <label class="btn btn-secondary relative min-h-12 sm:mt-[30px]"><x-icon name="qr" />{{ __('Read a QR code') }}<input type="file" accept="image/*" class="sr-only" x-on:change="readQr($event, {{ $state }}, @js($qrMessages))"></label>
    </div>
    <p class="hint mt-1" role="status" x-text="{{ $state }}.qrStatus"></p>
    <p x-show="services[{{ $state }}.platform] === 'steam'" x-cloak class="mt-2 text-[15px]">{{ __('The codes of the Steam mobile app are of another kind and cannot be calculated here. For Steam Guard, use the code sent by email.') }}</p>
</div>

<div x-show="ambiguous.includes({{ $state }}.platform) && ({{ $state }}.emailCode || {{ $state }}.totpCode)" x-cloak class="flex gap-3 text-[15px]">
    <x-icon name="shield" size="20" class="mt-0.5 shrink-0 text-coral" />
    <p>{{ __('A code of this platform can also confirm a password or email change. Limit the number of codes when you generate keys for this game.') }}</p>
</div>
