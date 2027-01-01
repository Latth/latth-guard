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
        @if($covers->isNotEmpty())
            <div class="hidden flex-1 justify-center gap-[18px] lg:flex" aria-hidden="true">
                @foreach($covers as $account)
                    <div class="{{ $loop->last && ! $loop->first ? 'mt-[70px]' : '' }} max-w-[300px] min-w-0 flex-1 self-start"><x-cover :account="$account" /></div>
                @endforeach
            </div>
        @endif
    </div>
@endsection
