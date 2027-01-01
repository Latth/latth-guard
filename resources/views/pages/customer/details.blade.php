@extends('layouts.customer')

@section('title', $slot?->account->title ?? __('Account'))

@section('content')
    @auth('customer')
        <div><x-back-link :href="route('customer.my-games')">{{ __('My games') }}</x-back-link></div>
    @endauth

    @if($slots->count() > 1 || $code->freeSlots() > 0)
        <nav aria-label="{{ __('Your games') }}" class="mt-2 mb-8 flex flex-wrap gap-2.5">
            @foreach($slots as $item)
                <a href="{{ route('customer.account-details', ['account' => $item->account_id]) }}" @if($item->is($slot)) aria-current="page" @endif
                    class="flex items-center gap-2.5 rounded-[10px] border py-[7px] pe-4 ps-[7px] text-[15px] font-[650] {{ $item->is($slot) ? 'border-brass bg-surface-2' : 'border-line hover:bg-surface-2' }}">
                    <x-cover :account="$item->account" :titled="false" class="!w-[30px] shrink-0 !rounded" />{{ $item->account->title }}
                </a>
            @endforeach
            @if($code->freeSlots() > 0)
                <a href="{{ route('customer.game-select') }}" class="flex min-h-11 items-center gap-2 px-3.5 text-[15px] font-[650]"><x-icon name="plus" size="17" class="text-brass" />{{ __('Add a game') }}</a>
            @endif
        </nav>
    @endif

    @if($slot)
        @php $account = $slot->account; @endphp
        <div class="grid items-start gap-7 md:grid-cols-[minmax(180px,300px)_1fr] md:gap-11">
            <x-cover :account="$account" class="max-w-[170px] md:max-w-none" />

            <div class="flex min-w-0 flex-col gap-7">
                <div>
                    <h1 class="display mb-2 text-[clamp(36px,5vw,58px)] !leading-none !tracking-[-0.035em]">{{ $account->title }}</h1>
                    <p class="text-muted">
                        @if($account->platform_name){{ __(':platform account.', ['platform' => $account->platform_name]) }}@endif
                        {{ $code->expiresAt() ? __('Your key is valid until :date.', ['date' => \App\Utils\Format::date($code->expiresAt())]) : __('Your key has no end date.') }}
                    </p>
                </div>

                <dl class="border-b border-line" x-data="{ shown: false }">
                    <div class="flex items-center gap-2.5 border-t border-line py-4">
                        <div class="min-w-0 flex-1">
                            <dt class="text-sm text-muted">{{ __('Username') }}</dt>
                            <dd class="font-mono text-lg tracking-tight [overflow-wrap:anywhere]">{{ $account->username }}</dd>
                        </div>
                        <x-copy-button :value="$account->username" :label="__('Copy the username')" />
                    </div>
                    @if($account->steam_password)
                        <div class="flex items-center gap-2.5 border-t border-line py-4">
                            <div class="min-w-0 flex-1">
                                <dt class="text-sm text-muted">{{ __('Password') }}</dt>
                                <dd class="font-mono text-lg tracking-tight [overflow-wrap:anywhere]"><span x-show="!shown">••••••••••</span><span x-show="shown" x-cloak>{{ $account->steam_password }}</span></dd>
                            </div>
                            <button type="button" class="icon-btn" @click="shown = !shown" :aria-pressed="shown" aria-label="{{ __('Show the password') }}" title="{{ __('Show the password') }}"><x-icon name="eye" /></button>
                            <x-copy-button :value="$account->steam_password" :label="__('Copy the password')" />
                        </div>
                    @endif
                </dl>

                @if($account->notes)
                    <div class="flex gap-3 text-[15.5px]">
                        <x-icon name="bell" size="20" class="mt-0.5 text-ice" />
                        <p class="max-w-[600px] whitespace-pre-line"><strong>{{ __('Note from the store') }}:</strong> {{ $account->notes }}</p>
                    </div>
                @endif
            </div>
        </div>

        <div class="mt-10 flex flex-col gap-5">
            @if($account->otp_type === 'email')
                <x-code-box type="guard" :slot-model="$slot" :license-key="$code" :platform="$account->platform_name ?: 'Steam'" />
            @endif
            @if($account->has_rockstar)
                <x-code-box type="totp" :slot-model="$slot" :license-key="$code" :platform="$account->platform_name" />
            @endif
            @if($account->otp_type !== 'email' && ! $account->has_rockstar)
                <div class="card flex items-center gap-4">
                    <x-icon name="check" size="30" class="text-mint" />
                    <x-heading :sub="__('Sign in with the username and password.')">{{ __('This account needs no code') }}</x-heading>
                </div>
            @endif
        </div>
    @else
        <x-empty :title="__('This game is no longer available')">{{ __('The store removed the account. Report the problem and they will get back to you.') }}</x-empty>
    @endif

    <div class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        @foreach($notifications as $notice)
            <div class="card"><x-heading size="text-lg" class="whitespace-pre-line" :sub="$notice->content">{{ $notice->title }}</x-heading></div>
        @endforeach
        @foreach($storeEvents as $event)
            <div class="card"><x-heading size="text-lg" class="whitespace-pre-line" :sub="$event->content">{{ $event->title }}</x-heading></div>
        @endforeach
        @foreach($predefinedEvents as $event)
            <div class="card"><x-heading size="text-lg" :sub="__($event->description)">{{ __($event->title) }}</x-heading></div>
        @endforeach
        <div class="card flex flex-col items-start gap-3.5">
            <x-heading size="text-lg" :sub="__('Report the problem to the store. Your account details are added for you.')">{{ __('Cannot get in?') }}</x-heading>
            <a href="{{ route('customer.report', $slot ? ['account' => $slot->account_id] : []) }}" class="btn btn-secondary"><x-icon name="flag" />{{ __('Report a problem') }}</a>
        </div>
        @if($code->store->contactLinks())
            <div class="card flex flex-col items-start gap-3.5">
                <x-heading size="text-lg" :sub="__('For questions about your purchase.')">{{ __('Contact :store', ['store' => $code->store->store_name]) }}</x-heading>
                <x-store-contact :store="$code->store" />
            </div>
        @endif
    </div>
@endsection
