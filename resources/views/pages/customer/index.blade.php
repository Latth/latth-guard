@extends('layouts.customer')

@section('title', __('Redeem key'))

@section('content')
    <div class="flex flex-col items-center">
        <h1 class="hero-title mt-4 text-center">{{ __('Enter your key, start playing.') }}</h1>

        <div class="mt-10 flex w-full max-w-[1060px] justify-center gap-4" aria-hidden="true">
            @foreach(['last-bend' => 'mt-[54px] hidden sm:block', 'deep-route' => 'mt-[18px]', 'orbit-9' => '', 'north-line' => 'mt-[26px]', 'neon-harbor' => 'mt-[62px] hidden sm:block'] as $cover => $class)
                <img src="{{ asset("img/covers/art/{$cover}.svg") }}" alt="" width="300" height="450" class="{{ $class }} h-auto max-w-[212px] min-w-0 flex-1 self-start rounded-lg">
            @endforeach
        </div>

        <div class="relative -mt-12 w-full max-w-[940px] md:-mt-24">
            <div class="split-card shadow-[0_24px_60px_-12px_rgb(0_0_0/0.75)]">
                <div class="split-body">@include('includes.key-form')</div>
                @if($lastGames !== null)
                    <div class="split-side">
                        <div>
                            <div class="display text-lg">{{ __('You were here before') }}</div>
                            @if($lastGames)
                                <div class="mt-1.5 text-[15px] leading-normal text-muted">{{ $lastGames }}</div>
                            @endif
                        </div>
                        <a href="{{ route('customer.account-details') }}" class="link inline-flex min-h-11 items-center gap-2 text-[15px] font-[650]">{{ __('Continue where you left off') }}<x-icon name="arrow" size="16" /></a>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <ol class="mt-14 grid gap-7 md:grid-cols-3">
        @foreach([
            [__('Enter your key'), __('The code is in the message from your seller.')],
            [__('Pick your game'), __('You see the games your key opens.')],
            [__('Get the login code'), __('If Steam or Rockstar asks for a code, you get it here.')],
        ] as [$title, $text])
            <li class="flex items-start gap-3.5">
                <span class="display min-w-[26px] text-3xl !leading-none text-brass">{{ $loop->iteration }}</span>
                <span><strong class="block text-[17px] font-[680]">{{ $title }}</strong><span class="text-muted">{{ $text }}</span></span>
            </li>
        @endforeach
    </ol>
@endsection
