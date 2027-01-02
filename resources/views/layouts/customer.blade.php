{{--
    Müşteri sayfaları. look: sayfanın teması; verilmezse sitenin teması.
    brandStore: üst bölümde uygulama yerine mağaza görünür. bleed: içerik ekranın kenarlarına kadar uzanır.
--}}
@extends('layouts.base')

@php
    $look ??= app(\App\Services\ThemeService::class)->look();
    $brandStore ??= null;
    $bleed ??= false;
@endphp

@section('body')
    <div class="site">
        <header class="site-header">
            @if($brandStore)
                <a href="{{ route('customer.store-landing', $brandStore->slug) }}" class="site-brand display">
                    <x-store-avatar :store="$brandStore" /><span class="truncate">{{ $brandStore->store_name }}</span>
                </a>
            @else
                <x-brand />
            @endif
            <nav aria-label="{{ __('Main menu') }}" class="site-nav">
                @yield('nav')
                @auth('customer')
                    <a href="{{ route('customer.my-games') }}" class="btn min-h-11" aria-label="{{ __('My games') }}"><x-icon name="user" /><span class="hidden sm:inline">{{ __('My games') }}</span></a>
                @else
                    <a href="{{ route('customer.login') }}" class="btn min-h-11" aria-label="{{ __('Log in') }}"><x-icon name="user" /><span class="hidden sm:inline">{{ __('Log in') }}</span></a>
                @endauth
                <x-lang-switch />
            </nav>
        </header>

        <main @class(['site-main', 'is-bleed' => $bleed])>
            @if(session()->hasAny(['success', 'error']))
                <div @class(['mb-6', 'wrap' => $bleed])>@include('includes.flash')</div>
            @endif
            @yield('content')
        </main>

        <footer class="site-footer" id="contact">
            @if($brandStore)
                <span>© {{ date('Y') }} {{ $brandStore->store_name }}</span>
                @unless($look->isPlain())
                    <x-store-contact :store="$brandStore" />
                @endunless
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

    @if($look->isPreview)
        <form method="POST" action="{{ route('store.theme-preview.end') }}" class="preview-bar">
            @csrf
            @method('DELETE')
            <span>{{ __('You are trying the :name theme. Only you see it.', ['name' => $look->theme->label()]) }}</span>
            <button type="submit">{{ __('Back to the panel') }}</button>
        </form>
    @endif
@endsection
