@extends('layouts.customer', ['brandStore' => $store])

@section('title', $store->store_name)

@section('nav')
    @include('includes.store-nav')
@endsection

@section('content')
    @php
        $rewards = $activeEvents->whereNotNull('reward_threshold');
        $tints = ['#ffc3a6', '#b9cdf6', '#9fe7c0', '#f9b3cf', '#ffe07a', '#9adfe0'];
    @endphp
    <div class="flex flex-col gap-5">
        @include('themes.showcase.hero', [
            'title' => __('Your game is ready. Your turn.'),
            'text' => __('Open your account with the key you bought from :store and get the login code here, at any hour.', ['store' => $store->store_name]),
            'games' => $featuredGames,
        ])

        @if($recentSales->isNotEmpty() || $reviews->isNotEmpty() || $rewards->isNotEmpty())
            <section class="grid grid-cols-[repeat(auto-fit,minmax(min(300px,100%),1fr))] gap-5">
                @if($recentSales->isNotEmpty())
                    <div class="box flex flex-col gap-3.5">
                        <h2 class="display text-[22px]">{{ __('Recent sales') }}</h2>
                        @foreach($recentSales->take(3) as $sale)
                            <div class="flex items-center gap-[13px]">
                                <x-cover :account="$sale['account']" :title="$sale['title']" :titled="false" class="!w-9 shrink-0 !rounded-[10px]" />
                                <span class="min-w-0 flex-1 leading-tight font-semibold">{{ $sale['title'] }}</span>
                                <span class="text-[15px] whitespace-nowrap text-muted">{{ \App\Utils\Format::ago($sale['at']) }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif

                @if($reviews->isNotEmpty())
                    <div class="box box-leaf flex flex-col items-start justify-between gap-5">
                        <strong class="text-[clamp(92px,9vw,132px)] leading-[0.8] font-[850] tracking-[-0.07em]">{{ \App\Utils\Format::number($reviews->avg('rating'), 1) }}</strong>
                        <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5">
                            <x-stars :rating="$reviews->avg('rating')" size="26" />
                            <a href="#reviews" class="text-lg font-semibold underline underline-offset-4">{{ trans_choice(':count review|:count reviews', $reviews->count()) }}</a>
                        </div>
                    </div>
                @endif

                @foreach($rewards as $event)
                    <div class="box box-accent flex flex-col justify-between gap-5">
                        <div>
                            <h2 class="display mb-1.5 text-[clamp(28px,2.6vw,34px)] !leading-none">{{ __($event->title) }}</h2>
                            <p class="text-[15.5px] leading-[1.4]">{{ __($event->description) }}</p>
                        </div>
                        <div class="flex items-center gap-[7px]" aria-hidden="true">
                            @for($i = 0; $i < min($event->reward_threshold, 10); $i++)<span class="stamp"></span>@endfor
                            <span class="grid aspect-square flex-[1.45] -rotate-8 place-items-center rounded-full bg-[#ffd23f] text-[#191536]"><x-icon name="gift" size="30" /></span>
                        </div>
                        <a href="{{ route('customer.register') }}" class="btn self-start !text-[#191536]">{{ __('Create account') }}</a>
                    </div>
                @endforeach
            </section>
        @endif

        @if($featuredGames->isNotEmpty())
            <section class="box box-lg mt-6 flex flex-col gap-7" x-data="{ platform: '' }">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <h2 class="display section-title">{{ __('Featured games') }}</h2>
                    <x-platform-tabs :games="$featuredGames" />
                </div>
                <div class="grid grid-cols-2 gap-x-4 gap-y-[26px] sm:grid-cols-3 lg:grid-cols-6">
                    @foreach($featuredGames as $account)
                        <a href="{{ route('customer.games', $store->slug) }}" class="showcase-card" x-show="! platform || platform === @js($account->serviceName())">
                            <span style="background: {{ $tints[$loop->index % count($tints)] }}"><x-cover :account="$account" /></span>
                            <span class="flex flex-col px-1"><strong class="text-[17px] leading-tight font-bold">{{ $account->title }}</strong><span class="text-[15px] text-muted">{{ $account->serviceName() }}</span></span>
                        </a>
                    @endforeach
                </div>
                <a href="{{ route('customer.games', $store->slug) }}" class="btn btn-secondary self-start">{{ trans_choice('See the game|See all :count games', $totalGames) }}</a>
            </section>
        @endif

        <section id="how" class="flex flex-col gap-7 pt-10 pb-4">
            <h2 class="display section-title">{{ __('Playing in three steps') }}</h2>
            @include('themes.showcase.steps')
        </section>

        @if($announcements->isNotEmpty())
            <section class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($announcements as [$title, $text])
                    <div class="box box-sky"><x-heading size="text-[23px]" class="whitespace-pre-line" :sub="$text">{{ $title }}</x-heading></div>
                @endforeach
            </section>
        @endif

        @if($reviews->isNotEmpty())
            <section id="reviews" class="flex flex-col gap-7 pt-10">
                <h2 class="display section-title">{{ __('What players say') }}</h2>
                <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($reviews->take(9) as $review)
                        <figure class="flex flex-col gap-3.5">
                            <blockquote @class(['bubble text-pretty', 'box-peach' => $loop->index % 3 === 0, 'box-sun' => $loop->index % 3 === 2])>{{ $review->review_text }}</blockquote>
                            <figcaption class="flex flex-wrap items-center gap-3 ps-2 font-semibold">{{ $review->reviewer_name }}<x-stars :rating="$review->rating" /></figcaption>
                        </figure>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection
