@extends('layouts.customer', ['brandStore' => $store])

@section('title', $store->store_name)

@section('nav')
    <a href="{{ route('customer.games', $store->slug) }}" class="hidden min-h-11 items-center px-2 text-[15px] font-semibold md:inline-flex">{{ __('Games') }}</a>
    <a href="#how" class="hidden min-h-11 items-center px-2 text-[15px] font-semibold md:inline-flex">{{ __('How it works') }}</a>
@endsection

@section('content')
    <div class="grid items-center gap-10 py-2 lg:grid-cols-[1.1fr_1fr] lg:gap-12">
        <div>
            <h1 class="hero-title mb-4 !text-[clamp(40px,5.4vw,74px)]">{{ __('Your game is ready. Your turn.') }}</h1>
            <p class="mb-6 max-w-[500px] text-[19px] leading-normal text-muted text-pretty">{{ __('Open your account with the key you bought from :store and get the login code here, at any hour.', ['store' => $store->store_name]) }}</p>
            @if($reviews->isNotEmpty())
                <div class="flex flex-wrap items-center gap-3">
                    <x-stars :rating="$reviews->avg('rating')" size="20" />
                    <span><strong>{{ \App\Utils\Format::number($reviews->avg('rating'), 1) }}</strong> <span class="text-muted">{{ trans_choice(':count review|:count reviews', $reviews->count()) }}</span></span>
                </div>
            @endif
        </div>
        <div class="split-card w-full max-w-[520px]"><div class="split-body">@include('includes.key-form', ['stacked' => true])</div></div>
    </div>

    @if($recentSales->isNotEmpty())
        <div class="mt-11 flex items-center gap-8 overflow-x-auto [scrollbar-width:none] border-y border-line py-3.5">
            <span class="text-[15px] font-[650] whitespace-nowrap text-brass">{{ __('Recent sales') }}</span>
            @foreach($recentSales as $sale)
                <span class="inline-flex items-center gap-2.5 text-[15px] whitespace-nowrap">
                    <x-cover :account="$sale['account']" :title="$sale['title']" :titled="false" class="!w-6 shrink-0 !rounded-sm" />
                    <strong class="font-[650]">{{ $sale['title'] }}</strong>
                    <span class="text-muted">{{ \App\Utils\Format::ago($sale['at']) }}</span>
                </span>
            @endforeach
        </div>
    @endif

    @if($featuredGames->isNotEmpty())
        <section class="mt-11">
            <div class="mb-4 flex items-center justify-between gap-3">
                <h2 class="display text-[clamp(24px,3vw,30px)]">{{ __('Featured games') }}</h2>
                <a href="{{ route('customer.games', $store->slug) }}" class="link inline-flex min-h-11 items-center font-[650]">{{ trans_choice('See the game|See all :count games', $totalGames) }}</a>
            </div>
            <div class="grid grid-cols-2 gap-[18px] sm:grid-cols-3 lg:grid-cols-6">
                @foreach($featuredGames as $account)
                    <a href="{{ route('customer.games', $store->slug) }}" aria-label="{{ $account->title }}"><x-cover :account="$account" /></a>
                @endforeach
            </div>
        </section>
    @endif

    <section id="how" class="mt-[74px] grid gap-8 lg:grid-cols-[1fr_2fr] lg:gap-11">
        <h2 class="display text-[clamp(30px,4vw,38px)] !leading-[1.05]">{{ __('Playing in three steps') }}</h2>
        <ol>
            @foreach([
                [__('Enter your key'), __('Paste the code you got with your purchase into the box above.')],
                [__('Pick your game and sign in'), __('The username and password appear on the screen. Use them in the launcher.')],
                [__('Get the login code'), __('When the launcher asks for a code, press the button to get it.')],
            ] as [$title, $text])
                <li class="flex gap-5 border-t border-line py-[18px]">
                    <span class="display min-w-7 text-3xl !leading-[1.1] text-brass">{{ $loop->iteration }}</span>
                    <span><strong class="block text-lg font-[680]">{{ $title }}</strong><span class="text-muted">{{ $text }}</span></span>
                </li>
            @endforeach
        </ol>
    </section>

    @foreach($activeEvents as $event)
        @if($event->reward_threshold)
            <section class="split-card mt-16">
                <div class="split-body">
                    <h2 class="display mb-2.5 text-[clamp(28px,4vw,36px)] !leading-[1.08]">{{ __($event->title) }}</h2>
                    <p class="max-w-[520px] text-[17px] text-muted">{{ __($event->description) }}</p>
                </div>
                <div class="split-side">
                    <div class="text-[15px] font-semibold">{{ __('No email needed, just a username.') }}</div>
                    <a href="{{ route('customer.register') }}" class="btn btn-primary">{{ __('Create account') }}</a>
                </div>
            </section>
        @endif
    @endforeach

    @if($announcements->isNotEmpty())
        <section class="mt-16 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($announcements as [$title, $text])
                <div class="card"><x-heading size="text-lg" class="whitespace-pre-line" :sub="$text">{{ $title }}</x-heading></div>
            @endforeach
        </section>
    @endif

    @if($reviews->isNotEmpty())
        <section class="mt-16">
            <h2 class="display mb-5 text-[clamp(24px,3vw,30px)]">{{ __('What players say') }}</h2>
            <div class="grid gap-7 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($reviews->take(9) as $review)
                    <figure class="flex flex-col gap-2.5 border-t border-line pt-[18px]">
                        <x-stars :rating="$review->rating" />
                        <blockquote class="text-[17px] leading-normal text-pretty">{{ $review->review_text }}</blockquote>
                        <figcaption class="text-[14.5px] text-muted">{{ $review->reviewer_name }}</figcaption>
                    </figure>
                @endforeach
            </div>
        </section>
    @endif

    @if($store->contactLinks())
        <section class="mt-16 flex flex-wrap items-center justify-between gap-5 border-t border-line pt-8">
            <x-heading size="text-[clamp(24px,3vw,30px)]" :sub="__('Ask before you buy, or when something does not work.')">{{ __('Contact') }}</x-heading>
            <x-store-contact :store="$store" />
        </section>
    @endif
@endsection
