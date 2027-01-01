{{-- Outlook ve Hotmail kutusunu bağlama; hesap formunun içinde, kayıtlı e-posta Microsoft'a aitse --}}
@php
    $mailboxOptions = [
        'startUrl' => route('store.microsoft.start', $account),
        'checkUrl' => route('store.microsoft.check', $account),
        'address' => $account->mailbox_token ? $account->mailbox_address : null,
        'messages' => [
            'declined' => __('The connection was refused on the Microsoft page.'),
            'expired' => __('The code has expired. Start again.'),
            'failed' => __('The mailbox could not be connected. Reload the page and try again.'),
        ],
    ];
@endphp

<section id="mailbox" class="form-section" x-data="microsoftMailbox({{ Js::from($mailboxOptions) }})">
    <x-heading size="text-[19px]" :sub="__('Microsoft does not accept passwords here. You connect the mailbox once, on the page of Microsoft.')">{{ __('Outlook mailbox') }}</x-heading>
    <div class="flex min-w-0 flex-col items-start gap-4" aria-live="polite">
        <div x-show="address" x-cloak class="flex flex-wrap items-center gap-3">
            <x-chip tone="green" icon="check">{{ __('Connected') }}</x-chip>
            <span class="font-mono text-sm [overflow-wrap:anywhere]" x-text="address"></span>
        </div>
        @if($account->mailbox_address && ! $account->mailbox_token)
            <p x-show="!address" class="text-coral">{{ __('The connection to this mailbox was lost. Connect it again.') }}</p>
        @endif

        <div x-show="code" x-cloak class="card flex w-full flex-col items-start gap-4">
            <p>{{ __('Open the Microsoft page, sign in with the email of this account and enter this code. Use a private window if you are signed in to another Microsoft account.') }}</p>
            <output class="font-mono text-3xl font-bold tracking-wide text-brass" x-text="code"></output>
            <a :href="url" target="_blank" rel="noopener noreferrer" class="btn btn-primary"><x-icon name="link" />{{ __('Open the Microsoft page') }}</a>
            <p class="hint">{{ __('This page notices it by itself when you are done. Keep it open.') }}</p>
        </div>

        <p x-show="error" x-cloak x-text="error" role="alert" class="text-coral"></p>
        <button type="button" x-show="!code" class="btn btn-secondary" @click="connect" :disabled="loading"><x-icon name="mail" /><span x-text="address ? @js(__('Connect again')) : @js(__('Connect with Microsoft'))">{{ __('Connect with Microsoft') }}</span></button>
    </div>
</section>
