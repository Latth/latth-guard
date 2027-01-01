{{-- Giriş ve kayıt: solda form, sağda kapaklar --}}
@extends('layouts.customer')

@section('content')
    <div class="flex items-center gap-[72px] py-4 md:py-6">
        <div class="flex w-full max-w-[430px] flex-col gap-6">
            <div>
                <h1 class="page-title mb-2.5">@yield('headline')</h1>
                <p class="text-[17px] text-muted text-pretty">@yield('intro')</p>
            </div>
            @yield('form')
        </div>
        <div class="hidden flex-1 gap-[18px] lg:flex" aria-hidden="true">
            @foreach($covers as $cover => $class)
                <img src="{{ asset("img/covers/{$cover}.svg") }}" alt="" width="300" height="450" class="{{ $class }} h-auto min-w-0 flex-1 self-start rounded-lg">
            @endforeach
        </div>
    </div>
@endsection
