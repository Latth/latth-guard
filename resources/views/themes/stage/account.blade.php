@extends('layouts.customer', ['brandStore' => $code->store, 'bleed' => true])

@section('title', $slot?->account->title ?? __('Account'))

@section('content')
    <div class="relative">
        @if($slot)
            <div class="stage-backdrop" aria-hidden="true"><x-art :account="$slot->account" :lazy="false" /></div>
        @endif

        <div class="wrap relative flex flex-col gap-11 pt-5">
            <div class="flex flex-col gap-3">
                @auth('customer')
                    <div><x-back-link :href="route('customer.my-games')">{{ __('My games') }}</x-back-link></div>
                @endauth
                @include('includes.game-tabs')
            </div>

            @if($slot)
                @php $account = $slot->account; @endphp
                <div class="flex flex-wrap items-end gap-x-12 gap-y-8">
                    <x-cover :account="$account" class="!w-[clamp(130px,19vw,262px)] shrink-0 shadow-[0_34px_70px_-24px_#000]" />
                    <div class="flex min-w-0 flex-[1_1_440px] flex-col gap-[26px] max-sm:basis-full">
                        <div>
                            <h1 class="hero-title mb-3 !text-[clamp(38px,5.6vw,78px)] [overflow-wrap:anywhere]">{{ $account->title }}</h1>
                            <p class="text-[17px] text-[#d5dcea]">@include('includes.account-summary')</p>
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
    </div>
@endsection
