{{-- Panel girişi panel gibi görünür, sitenin temasını kullanmaz --}}
@extends('layouts.customer', ['look' => new \App\Utils\Look])

@section('content')
    <div class="mx-auto flex w-full max-w-[470px] flex-col gap-7 py-4 md:py-8">
        <div>
            <h1 class="page-title mb-2.5">@yield('title')</h1>
            <p class="text-[17px] text-muted text-pretty">@yield('intro')</p>
        </div>
        @yield('form')
    </div>
@endsection
