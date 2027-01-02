@extends('layouts.customer')

@section('title', $slot?->account->title ?? __('Account'))

@section('content')
    @auth('customer')
        <div><x-back-link :href="route('customer.my-games')">{{ __('My games') }}</x-back-link></div>
    @endauth

    @include('includes.game-tabs')

    @if($slot)
        @php $account = $slot->account; @endphp
        <div class="grid items-start gap-7 md:grid-cols-[minmax(180px,300px)_1fr] md:gap-11">
            <x-cover :account="$account" class="max-w-[170px] md:max-w-none" />

            <div class="flex min-w-0 flex-col gap-7">
                <div>
                    <h1 class="display mb-2 text-[clamp(36px,5vw,58px)] !leading-none !tracking-[-0.035em]">{{ $account->title }}</h1>
                    <p class="text-muted">@include('includes.account-summary')</p>
                </div>

                @unless($account->linkedLogin)
                    <x-login-details :login="$account" />
                @endunless

                @if($account->notes)
                    <div class="flex gap-3 text-[15.5px]">
                        <x-icon name="bell" size="20" class="mt-0.5 text-ice" />
                        <p class="max-w-[600px] whitespace-pre-line"><strong>{{ __('Note from the store') }}:</strong> {{ $account->notes }}</p>
                    </div>
                @endif
            </div>
        </div>

        @include('includes.account-logins')
    @else
        @include('includes.account-missing')
    @endif

    @include('includes.account-cards')
@endsection
