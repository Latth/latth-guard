{{-- Müşteri sayfaları. $brandStore verilirse üst bölümde uygulama yerine mağaza görünür. --}}
@extends('layouts.base')

@section('body')
    @php $brandStore ??= null; @endphp
    <div class="flex min-h-svh flex-col">
        <header class="mx-auto flex w-full max-w-[1180px] items-center justify-between gap-2 px-4 py-4 sm:gap-3 md:px-6">
            @if($brandStore)
                <a href="{{ route('customer.store-landing', $brandStore->slug) }}" class="display inline-flex min-h-11 min-w-0 items-center gap-2.5 text-lg sm:gap-3 sm:text-xl">
                    <x-store-avatar :store="$brandStore" /><span class="truncate">{{ $brandStore->store_name }}</span>
                </a>
            @else
                <x-brand />
            @endif
            <nav aria-label="{{ __('Main menu') }}" class="flex shrink-0 items-center gap-1.5 sm:gap-2.5">
                @yield('nav')
                @auth('customer')
                    <a href="{{ route('customer.my-games') }}" class="btn min-h-11" aria-label="{{ __('My games') }}"><x-icon name="user" /><span class="hidden sm:inline">{{ __('My games') }}</span></a>
                @else
                    <a href="{{ route('customer.login') }}" class="btn min-h-11" aria-label="{{ __('Log in') }}"><x-icon name="user" /><span class="hidden sm:inline">{{ __('Log in') }}</span></a>
                @endauth
                <x-lang-switch />
            </nav>
        </header>

        <main class="mx-auto flex w-full max-w-[1180px] flex-1 flex-col px-4 pt-6 pb-16 md:px-6">
            @if(session()->hasAny(['success', 'error']))
                <div class="mb-6">@include('includes.flash')</div>
            @endif
            @yield('content')
        </main>

        <footer class="mx-auto flex w-full max-w-[1180px] flex-wrap justify-between gap-3 border-t border-line px-4 pt-6 pb-8 text-sm text-muted md:px-6">
            @if($brandStore)
                <span>© {{ date('Y') }} {{ $brandStore->store_name }}</span>
                <span>{{ __('Powered by') }} <a href="{{ route('home') }}" class="link">{{ config('app.name') }}</a></span>
            @else
                <span>© {{ date('Y') }} @if($url = config('guard.footer_url'))<a href="{{ $url }}" class="link">{{ config('app.name') }}</a>@else{{ config('app.name') }}@endif</span>
                <span class="flex gap-5">
                    <a href="{{ route('dealer.apply') }}" class="link">{{ __('Become a dealer') }}</a>
                    <a href="{{ route('store.login') }}" class="link">{{ __('Store login') }}</a>
                </span>
            @endif
        </footer>
    </div>
@endsection
