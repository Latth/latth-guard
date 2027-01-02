@extends('layouts.customer', ['brandStore' => $code->store])

@section('title', $slot?->account->title ?? __('Account'))

@section('content')
    <div class="flex flex-col gap-5">
        @auth('customer')
            <div class="-my-2"><x-back-link :href="route('customer.my-games')">{{ __('My games') }}</x-back-link></div>
        @endauth
        @include('includes.game-tabs')

        @if($slot)
            @php $account = $slot->account; @endphp
            <div class="grid gap-5 lg:grid-cols-[1fr_2.4fr]">
                <div class="grid place-items-center rounded-[40px] bg-[#9adfe0] p-7"><x-cover :account="$account" class="sticker !w-[clamp(122px,17vw,236px)] -rotate-4" /></div>
                <div @class(['box box-lg flex flex-col gap-7', $account->linkedLogin ? 'justify-center' : 'justify-between'])>
                    <div>
                        <h1 class="hero-title mb-3 !text-[clamp(38px,5.6vw,80px)] [overflow-wrap:anywhere]">{{ $account->title }}</h1>
                        <p class="text-lg text-muted">@include('includes.account-summary')</p>
                    </div>
                    @unless($account->linkedLogin)
                        <x-login-details :login="$account" text />
                    @endunless
                </div>
            </div>

            @include('includes.account-logins')
        @else
            @include('includes.account-missing')
        @endif

        @include('includes.account-cards', ['notes' => true])
    </div>
@endsection
