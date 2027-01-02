{{-- Hata sayfaları. Veritabanı ve oturum çalışmasa da açılır; o zaman Sade tema görünür. Panelin hataları hep Sade'dir. --}}
@extends('layouts.base')

@php
    $look = request()->is('store/*', 'superadmin/*') ? new \App\Utils\Look : rescue(fn () => app(\App\Services\ThemeService::class)->look(), new \App\Utils\Look, false);
@endphp

@section('title', $title)

@section('body')
    <main class="mx-auto flex min-h-svh w-full max-w-[1180px] flex-col items-center px-4 py-8 text-center">
        <x-brand class="mb-12" href="/" />
        <div class="display text-[clamp(110px,20vw,230px)] !leading-[0.9] font-extrabold !tracking-[-0.06em] text-highlight">{{ $code }}</div>
        <h1 class="display mt-8 mb-3 text-[clamp(30px,4vw,46px)] !leading-[1.1] !tracking-[-0.03em]">{{ $title }}</h1>
        <p class="mb-7 max-w-[520px] text-lg text-muted text-pretty">{{ $text }}</p>
        <div class="flex flex-wrap justify-center gap-3">@yield('buttons')</div>
    </main>
@endsection
