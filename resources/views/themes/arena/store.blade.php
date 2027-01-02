@extends('layouts.customer', ['brandStore' => $store, 'bleed' => true])

@section('title', $store->store_name)

@section('nav')
    @include('includes.store-nav')
@endsection

@section('content')
    @include('themes.arena.hero', [
        'title' => __('Your game is ready. Your turn.'),
        'text' => __('Open your account with the key you bought from :store and get the login code here, at any hour.', ['store' => $store->store_name]),
        'games' => $featuredGames,
    ])

    @if($recentSales->isNotEmpty())
        {{-- Bant kesintisiz aksın diye liste iki kez yazılır; az satış varsa bir kopya ekranı doldurana kadar tekrarlanır --}}
        @php
            $moving = $look->motion;
            $copies = $moving ? (int) ceil(8 / $recentSales->count()) : 1;
        @endphp
        <div class="arena-ticker">
            <h2 class="arena-ticker-title">{{ __('Recent sales') }}</h2>
            <div @class(['arena-ticker-row', 'is-moving' => $moving])>
                @for($i = 0; $i < ($moving ? 2 : 1); $i++)
                    <ul @if($i > 0) aria-hidden="true" @endif>
                        @for($copy = 0; $copy < $copies; $copy++)
                            @foreach($recentSales as $sale)
                                <li class="inline-flex gap-3" @if($copy > 0) aria-hidden="true" @endif><strong class="font-extrabold">{{ $sale['title'] }}</strong><span class="opacity-75">{{ \App\Utils\Format::ago($sale['at']) }}</span></li>
                            @endforeach
                        @endfor
                    </ul>
                @endfor
            </div>
        </div>
    @endif

    @if($featuredGames->isNotEmpty())
        <section class="arena-section" x-data="{ platform: '' }">
            <div class="flex flex-wrap items-end justify-between gap-5">
                <h2 class="display section-title">{{ __('Featured games') }}</h2>
                <x-platform-tabs :games="$featuredGames" />
            </div>
            <div class="grid grid-cols-2 gap-x-2 gap-y-[30px] sm:grid-cols-3 lg:grid-cols-6">
                @foreach($featuredGames as $account)
                    <a href="{{ route('customer.games', $store->slug) }}" class="arena-card" x-show="! platform || platform === @js($account->serviceName())">
                        <x-cover :account="$account" :titled="false" />
                        <span class="flex flex-col"><strong class="display">{{ $account->title }}</strong><span class="text-base text-muted">{{ $account->serviceName() }}</span></span>
                    </a>
                @endforeach
            </div>
            <a href="{{ route('customer.games', $store->slug) }}" class="link inline-flex min-h-11 items-center self-start text-[19px] font-bold">{{ trans_choice('See the game|See all :count games', $totalGames) }}</a>
        </section>
    @endif

    <section id="how" class="mt-[84px] flex flex-col gap-9">
        <h2 class="display section-title px-(--gutter)">{{ __('Playing in three steps') }}</h2>
        @include('themes.arena.steps')
    </section>

    @foreach($activeEvents->whereNotNull('reward_threshold') as $event)
        <section class="arena-section !grid items-center gap-x-14 lg:grid-cols-[1.1fr_1fr]">
            <div class="flex flex-col items-start gap-[22px]">
                <h2 @class(['hero-title text-highlight', 'is-long' => mb_strlen(__($event->title)) > 16])>{{ __($event->title) }}</h2>
                <p class="max-w-[520px] text-[19px] text-muted">{{ __($event->description) }}</p>
                <div class="flex flex-wrap items-center gap-[18px]">
                    <a href="{{ route('customer.register') }}" class="btn btn-primary btn-lg">{{ __('Create account') }}</a>
                    <span class="text-muted">{{ __('No email needed, just a username.') }}</span>
                </div>
            </div>
            <div class="arena-slots" aria-hidden="true">
                @for($i = 0; $i < min($event->reward_threshold, 10); $i++)<span></span>@endfor
                <span><x-icon name="gift" size="56" /></span>
            </div>
        </section>
    @endforeach

    @if($announcements->isNotEmpty())
        <section class="arena-section !grid gap-x-12 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($announcements as [$title, $text])
                <x-heading size="text-[27px]" class="border-t-[3px] border-brass pt-4 whitespace-pre-line" :sub="$text">{{ $title }}</x-heading>
            @endforeach
        </section>
    @endif

    @if($reviews->isNotEmpty())
        <section class="arena-section">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <h2 class="display section-title">{{ __('What players say') }}</h2>
                <span class="text-[19px] text-muted"><strong class="display text-[54px] !leading-none text-highlight">{{ \App\Utils\Format::number($reviews->avg('rating'), 1) }}</strong> / 5, {{ trans_choice(':count review|:count reviews', $reviews->count()) }}</span>
            </div>
            <div class="grid gap-x-12 gap-y-9 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($reviews->take(9) as $review)
                    <figure class="flex flex-col gap-3.5">
                        <blockquote class="arena-quote text-pretty">{{ $review->review_text }}</blockquote>
                        <figcaption class="flex flex-wrap items-center gap-3 text-muted">{{ $review->reviewer_name }}<x-stars :rating="$review->rating" /></figcaption>
                    </figure>
                @endforeach
            </div>
        </section>
    @endif
@endsection
