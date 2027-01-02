@extends('layouts.customer', ['brandStore' => $code->store, 'bleed' => true])

@section('title', $slot?->account->title ?? __('Account'))

@section('content')
    @auth('customer')
        <div class="px-(--gutter)"><x-back-link :href="route('customer.my-games')">{{ __('My games') }}</x-back-link></div>
    @endauth
    @include('includes.game-tabs')

    @if($slot)
        @php $account = $slot->account; @endphp
        <section class="arena-title">
            <div class="arena-slab">
                <x-hero-title :text="$account->title" limit="15" />
                <p class="text-xl leading-snug font-[550]">@include('includes.account-summary')</p>
            </div>
            <div class="arena-art" aria-hidden="true"><x-art :account="$account" :lazy="false" /></div>
        </section>

        @unless($account->linkedLogin)
            <x-login-details :login="$account" text />
        @endunless

        @include('includes.account-logins')
    @else
        <div class="wrap">@include('includes.account-missing')</div>
    @endif

    @include('includes.account-cards', ['notes' => true])
@endsection
