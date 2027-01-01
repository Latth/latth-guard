{{-- Hesap ekleme ve düzenleme --}}
@extends('layouts.panel')

@section('title', $account->exists ? $account->title : __('Add account'))
@section('subtitle', $account->exists ? trans_choice('{0} No key uses :name yet.|{1} :count key uses :name.|[2,*] :count keys use :name.', $keyCount, ['name' => $account->username]) : __('Find the game, enter the sign-in details and choose how codes arrive.'))

@section('actions')
    <x-back-link :href="route('store.accounts')">{{ __('Accounts') }}</x-back-link>
@endsection

@section('content')
    @php
        // Formdaki iki giriş; hatadan dönünce yazılanlar kalır
        $state = fn (string $prefix, $login, string $platform) => [
            'platform' => old($prefix.'platform_name', $login?->platform_name) ?? $platform,
            'username' => old($prefix.'username', $login?->username) ?? '',
            'emailCode' => (bool) old($prefix.'email_code', $login?->email_code),
            'mailbox' => (string) old($prefix.'mailbox_id', $login?->mailbox_id ?? ($login?->exists || $mailboxes ? '' : 'new')),
            'totpCode' => (bool) old($prefix.'totp_code', $login?->totp_code),
            'secret' => old($prefix.'totp_secret', $login?->totp_secret) ?? '',
            'qrStatus' => '',
        ];
        $options = [
            'searchUrl' => route('api.steam-search'),
            'loginUrl' => route('api.steam-login'),
            'title' => old('title', $account->title) ?? '',
            'appId' => old('steam_app_id', $account->steam_app_id) ?? '',
            'cover' => old('custom_cover_url', $account->custom_cover_url) ?? '',
            'main' => $state('', $account, in_array('Steam', $platforms, true) ? 'Steam' : ''),
            'linked' => $state('linked_', $account->linkedLogin, ''),
            'hasLinked' => (bool) old('has_linked', $account->linkedLogin !== null),
            'services' => (object) $services->all(),
            'ambiguous' => $services->filter->isAmbiguous()->keys(),
            'mailboxes' => (object) $mailboxes,
        ];
        $qrMessages = ['done' => __('The key was read from the QR code.'), 'failed' => __('No QR code was found in the picture.')];
    @endphp

    <div x-data="accountForm({{ Js::from($options) }})" class="grid items-start gap-10 xl:grid-cols-[1fr_230px]">
        <form id="account-form" method="POST" action="{{ $account->exists ? route('store.update-account', $account) : route('store.store-account') }}" class="min-w-0" data-once>
            @csrf
            @if($account->exists) @method('PUT') @endif

            <section class="form-section">
                <x-heading size="text-[19px]" :sub="__('Search on Steam to fill in the name and the cover.')">{{ __('Game') }}</x-heading>
                <div class="flex min-w-0 flex-col gap-[18px]">
                    <div class="relative" @click.outside="results = []" @keydown.escape="results = []">
                        <x-field :label="__('Game name')" name="title" required maxlength="255" autocomplete="off" x-model="title" @input.debounce.300ms="search" />
                        <ul x-show="results.length" x-cloak class="absolute inset-x-0 z-10 mt-1.5 overflow-hidden rounded-lg border border-line bg-surface-3">
                            <template x-for="game in results" :key="game.id">
                                <li><button type="button" @click="choose(game)" class="flex w-full items-center gap-3 px-3.5 py-2.5 text-start text-[15px] font-semibold hover:bg-surface-2"><img :src="game.tiny_image" alt="" class="h-8 w-auto rounded"><span x-text="game.name"></span></button></li>
                            </template>
                        </ul>
                    </div>
                    <x-field :label="__('Steam app ID')" name="steam_app_id" mono maxlength="20" x-model="appId" :hint="__('Used for the cover.')" />
                    <x-field :label="__('Custom cover address')" name="custom_cover_url" maxlength="500" placeholder="https://" x-model="cover" :hint="__('Leave it empty to use the Steam cover. Pictures and short videos work.')" />
                </div>
            </section>

            <section class="form-section">
                <div class="flex flex-col items-start gap-3">
                    <x-heading size="text-[19px]" :sub="__('The account the customer opens first. Passwords are encrypted in the database.')">{{ __('Sign-in details') }}</x-heading>
                    @if($mailboxes)
                        <a href="{{ route('store.mailboxes') }}" class="link text-[14.5px]">{{ __('Change a saved mailbox') }}</a>
                    @endif
                </div>
                <div class="flex min-w-0 flex-col gap-[18px]">@include('includes.login-fields', ['prefix' => '', 'state' => 'main', 'login' => $account])</div>
            </section>

            <section class="form-section">
                <x-heading size="text-[19px]" :sub="__('Some Steam games also ask for a Rockstar, EA or Ubisoft account when they start.')">{{ __('Second account') }}</x-heading>
                <div class="flex min-w-0 flex-col gap-[18px]">
                    <x-switch-row name="has_linked" :sub="__('The customer sees it as a second step, with its own code.')" x-model="hasLinked">{{ __('This game asks for a second account') }}</x-switch-row>
                    <p x-show="suggestion && hasLinked" x-cloak role="status" class="flex gap-2.5 text-[15px]"><x-icon name="check" size="20" class="mt-0.5 shrink-0 text-mint" /><span x-text="@js(__('Steam says this game needs an account on :platform.')).replace(':platform', suggestion)"></span></p>
                    <div x-show="hasLinked" x-cloak class="flex min-w-0 flex-col gap-[18px]">@include('includes.login-fields', ['prefix' => 'linked_', 'state' => 'linked', 'login' => $account->linkedLogin])</div>
                </div>
            </section>

            <section class="form-section">
                <x-heading size="text-[19px]" :sub="__('Who sees this game and who can pick it?')">{{ __('Visibility') }}</x-heading>
                <div class="flex min-w-0 flex-col gap-[18px]">
                    <x-switch-row name="show_for_all" :checked="$account->show_for_all ?? true" :sub="__('When off, the game is marked as opening with its own key.')">{{ __('Open to everyone') }}</x-switch-row>
                    @if(auth()->user()->superadmin)
                        <x-field :label="__('Lowest dealer level')" name="min_tier" :value="$account->min_tier" :options="['' => __('Everyone'), 'bronze' => __('Bronze and up'), 'silver' => __('Silver and up'), 'gold' => __('Gold only')]" />
                    @endif
                    <x-field :label="__('Note to the customer')" name="notes" :value="$account->notes" rows="3" maxlength="5000" :placeholder="__('Shown on the account page')" />
                </div>
            </section>
        </form>

        <aside class="hidden flex-col gap-3.5 xl:flex">
            <span class="text-[15px] font-[650]">{{ __('Preview') }}</span>
            <span class="relative block aspect-[2/3] overflow-hidden rounded-lg bg-[#16404d]">
                <span class="display absolute inset-x-0 bottom-0 p-4 text-xl [overflow-wrap:anywhere]" x-text="title"></span>
                <template x-if="preview"><img :src="preview" :key="preview" alt="" class="absolute inset-0 size-full object-cover" x-on:error="$el.style.visibility = 'hidden'" x-on:load="$el.style.visibility = 'visible'"></template>
            </span>
            <span class="text-[14.5px] text-muted">{{ __('This is how customers see it.') }}</span>
        </aside>

        <div class="flex flex-wrap gap-3 border-t border-line pt-6 xl:-mt-4">
            <button type="submit" form="account-form" class="btn btn-primary btn-lg">{{ $account->exists ? __('Save') : __('Add account') }}</button>
            <a href="{{ route('store.accounts') }}" class="btn btn-lg">{{ __('Cancel') }}</a>
            @if($account->exists)
                <span class="sm:ms-auto"><x-delete-button :action="route('store.delete-account', $account)" label="" class="btn-lg" :confirm="__('Delete :name? Customers lose access to it at once.', ['name' => $account->title])">{{ __('Delete account') }}</x-delete-button></span>
            @endif
        </div>
    </div>
@endsection
