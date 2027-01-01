{{-- Hesap ekleme ve düzenleme --}}
@extends('layouts.panel')

@section('title', $account->exists ? $account->title : __('Add account'))
@section('subtitle', $account->exists ? trans_choice('{0} No key uses :name yet.|{1} :count key uses :name.|[2,*] :count keys use :name.', $keyCount, ['name' => $account->username]) : __('Find the game, enter the sign-in details and choose how codes arrive.'))

@section('actions')
    <x-back-link :href="route('store.accounts')">{{ __('Accounts') }}</x-back-link>
@endsection

@section('content')
    @php
        $options = [
            'searchUrl' => route('api.steam-search'),
            'title' => old('title', $account->title) ?? '',
            'appId' => old('steam_app_id', $account->steam_app_id) ?? '',
            'cover' => old('custom_cover_url', $account->custom_cover_url) ?? '',
            'mailbox' => (string) old('mailbox_id', $account->mailbox_id ?? ($account->exists || $mailboxes ? '' : 'new')),
            'secret' => old('rockstar_secret', $account->rockstar_secret) ?? '',
        ];
        $qrMessages = ['done' => __('The key was read from the QR code.'), 'failed' => __('No QR code was found in the picture.')];
        $platformNames = $platforms->pluck('name')->push($account->platform_name)->filter()->unique();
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
                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-field :label="__('Platform')" name="platform_name" :value="$account->platform_name" :options="$platformNames->combine($platformNames)" />
                        <x-field :label="__('Steam app ID')" name="steam_app_id" mono maxlength="20" x-model="appId" :hint="__('Used for the cover.')" />
                    </div>
                    <x-field :label="__('Custom cover address')" name="custom_cover_url" maxlength="500" placeholder="https://" x-model="cover" :hint="__('Leave it empty to use the Steam cover. Pictures and short videos work.')" />
                </div>
            </section>

            <section class="form-section">
                <x-heading size="text-[19px]" :sub="__('Passwords are encrypted in the database.')">{{ __('Sign-in details') }}</x-heading>
                <div class="grid min-w-0 gap-4 sm:grid-cols-2">
                    <x-field :label="__('Username')" name="username" :value="$account->username" mono required maxlength="255" autocomplete="off" autocapitalize="none" />
                    <x-field :label="__('Platform password')" name="steam_password" type="password" :value="$account->steam_password" maxlength="255" autocomplete="new-password" />
                </div>
            </section>

            <section class="form-section">
                <x-heading size="text-[19px]" :sub="__('Where Steam Guard codes arrive. Save it once, then pick it for other accounts.')">{{ __('Mailbox') }}</x-heading>
                <div class="flex min-w-0 flex-col gap-4">
                    <x-field :label="__('Mailbox')" name="mailbox_id" x-model="mailbox" :options="['' => __('Choose a mailbox')] + $mailboxes + ['new' => __('+ Add a new mailbox')]" />
                    <div x-show="mailbox === 'new'" x-cloak class="grid items-start gap-4 sm:grid-cols-2">@include('includes.mailbox-fields')</div>
                    @if($mailboxes)
                        <a href="{{ route('store.mailboxes') }}" class="link self-start text-[14.5px]">{{ __('Change a saved mailbox') }}</a>
                    @endif
                </div>
            </section>

            <section class="form-section">
                <x-heading size="text-[19px]" :sub="__('Where does the code come from when a customer asks for it?')">{{ __('Login code') }}</x-heading>
                <div class="flex min-w-0 flex-col gap-[18px]">
                    <fieldset class="flex flex-col gap-[18px]">
                        <legend class="sr-only">{{ __('Login code') }}</legend>
                        @foreach([
                            'email' => [__('Code sent by email'), __('The Steam Guard mail is read from the mailbox of this account.')],
                            'totp' => [__('2FA code'), __('Made from the secret key below, for Rockstar and others.')],
                            'none' => [__('No code needed'), __('The customer signs in with the username and password.')],
                        ] as $type => [$title, $text])
                            <label class="choice !items-start"><input type="radio" name="otp_type" value="{{ $type }}" class="mt-0.5" @checked(old('otp_type', $account->otp_type ?? 'email') === $type)><span><strong class="block font-[650]">{{ $title }}</strong><span class="text-[14.5px] leading-snug font-normal text-muted">{{ $text }}</span></span></label>
                        @endforeach
                    </fieldset>
                    <div>
                        <div class="grid items-start gap-3 sm:grid-cols-[1fr_auto]">
                            <x-field :label="__('2FA secret key')" name="rockstar_secret" mono maxlength="1000" autocomplete="off" x-model="secret" :placeholder="__('Optional')" :hint="__('An account can have both an email code and a 2FA code.')" />
                            <label class="btn btn-secondary relative min-h-12 sm:mt-[30px]"><x-icon name="qr" />{{ __('Read a QR code') }}<input type="file" accept="image/*" class="sr-only" @change="readQr($event, @js($qrMessages))"></label>
                        </div>
                        <p class="hint mt-1" role="status" x-text="qrStatus"></p>
                    </div>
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
