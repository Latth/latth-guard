{{-- Hata sayfaları. Veritabanına ve oturuma dokunmaz; onlar çalışmasa da açılır. --}}
@extends('layouts.base')

@section('title', $title)

@section('body')
    <main class="mx-auto flex min-h-svh w-full max-w-[1180px] flex-col items-center px-4 py-8 text-center">
        <x-brand class="mb-12" href="/" />
        <div class="ticket w-full max-w-[760px] -rotate-3"><div class="ticket-body display text-[clamp(90px,17vw,210px)] !leading-[0.9] font-extrabold !tracking-[-0.06em]">{{ $code }}</div></div>
        <h1 class="display mt-14 mb-3 text-[clamp(30px,4vw,46px)] !leading-[1.1] !tracking-[-0.03em]">{{ $title }}</h1>
        <p class="mb-7 max-w-[520px] text-lg text-muted text-pretty">{{ $text }}</p>
        <div class="flex flex-wrap justify-center gap-3">@yield('buttons')</div>
    </main>
@endsection
