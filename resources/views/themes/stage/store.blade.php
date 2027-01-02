@extends('layouts.customer', ['brandStore' => $store, 'bleed' => true])

@section('title', $store->store_name)

@section('nav')
    @include('includes.store-nav')
@endsection

@section('content')
    @php $slides = $featuredGames->filter->wideCovers()->take(4)->values(); @endphp
    <div class="stage" x-data="slideshow({{ Js::from(['count' => $slides->count(), 'auto' => $look->motion]) }})">
        @include('themes.stage.hero', [
            'title' => __('Your game is ready. Your turn.'),
            'text' => __('Open your account with the key you bought from :store and get the login code here, at any hour.', ['store' => $store->store_name]),
        ])

        <div class="relative">
            @include('themes.stage.glow')

            <div class="wrap relative">
                @if($recentSales->isNotEmpty())
                    <div class="flex items-center gap-[30px] overflow-x-auto [scrollbar-width:none] border-y border-line py-[18px] text-[15px] whitespace-nowrap">
                        <strong class="font-[650] text-highlight">{{ __('Recent sales') }}</strong>
                        @foreach($recentSales as $sale)
                            <span class="inline-flex items-center gap-2.5">
                                <x-cover :account="$sale['account']" :title="$sale['title']" :titled="false" class="!w-[26px] shrink-0 !rounded-sm" />
                                <strong class="font-semibold">{{ $sale['title'] }}</strong>
                                <span class="text-muted">{{ \App\Utils\Format::ago($sale['at']) }}</span>
                            </span>
                        @endforeach
                    </div>
                @endif

                @if($featuredGames->isNotEmpty())
                    <section class="flex flex-col gap-7 pt-[72px]" x-data="{ platform: '' }">
                        <div class="flex flex-wrap items-center justify-between gap-[18px]">
                            <h2 class="display section-title">{{ __('Featured games') }}</h2>
                            <x-platform-tabs :games="$featuredGames" />
                        </div>
                        <div class="grid grid-cols-2 gap-x-5 gap-y-[26px] sm:grid-cols-3 lg:grid-cols-6">
                            @foreach($featuredGames as $account)
                                <a href="{{ route('customer.games', $store->slug) }}" class="stage-card" x-show="! platform || platform === @js($account->serviceName())">
                                    <x-cover :account="$account" />
                                    <span class="flex flex-col"><strong class="leading-snug font-[650]">{{ $account->title }}</strong><span class="text-[14.5px] text-muted">{{ $account->serviceName() }}</span></span>
                                </a>
                            @endforeach
                        </div>
                        <a href="{{ route('customer.games', $store->slug) }}" class="link inline-flex min-h-11 items-center self-start font-semibold">{{ trans_choice('See the game|See all :count games', $totalGames) }}</a>
                    </section>
                @endif

                <section id="how" class="flex flex-col gap-[30px] pt-[84px]">
                    <h2 class="display section-title">{{ __('Playing in three steps') }}</h2>
                    @include('themes.stage.steps')
                </section>
            </div>
        </div>

        @foreach($activeEvents->whereNotNull('reward_threshold') as $event)
            <section class="stage-band">
                @if($slides->isNotEmpty())<x-art :account="$slides->last()" />@endif
                <div class="wrap flex flex-col items-start gap-[22px] py-[clamp(88px,9vw,130px)]">
                    <h2 class="hero-title max-w-[700px] !text-[clamp(38px,5.4vw,76px)]">{{ __($event->title) }}</h2>
                    <p class="max-w-[500px] text-lg text-[#d5dcea]">{{ __($event->description) }}</p>
                    <div class="flex flex-wrap items-center gap-4">
                        <a href="{{ route('customer.register') }}" class="btn btn-primary btn-lg">{{ __('Create account') }}</a>
                        <span class="text-[15px] text-[#d5dcea]">{{ __('No email needed, just a username.') }}</span>
                    </div>
                </div>
            </section>
        @endforeach

        @if($announcements->isNotEmpty())
            <section class="wrap grid gap-x-11 gap-y-8 pt-[84px] sm:grid-cols-2 lg:grid-cols-3">
                @foreach($announcements as [$title, $text])
                    <x-heading size="text-xl" class="border-t border-line pt-5 whitespace-pre-line" :sub="$text">{{ $title }}</x-heading>
                @endforeach
            </section>
        @endif

        @if($reviews->isNotEmpty())
            <section class="wrap flex flex-col gap-[34px] pt-[84px]">
                <div class="flex flex-wrap items-baseline justify-between gap-3">
                    <h2 class="display section-title">{{ __('What players say') }}</h2>
                    <span class="text-muted"><strong class="text-[22px] font-bold text-highlight">{{ \App\Utils\Format::number($reviews->avg('rating'), 1) }}</strong> / 5, {{ trans_choice(':count review|:count reviews', $reviews->count()) }}</span>
                </div>
                <div class="grid gap-x-11 gap-y-9 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($reviews->take(9) as $review)
                        <figure class="flex flex-col gap-3.5">
                            <x-stars :rating="$review->rating" />
                            <blockquote class="text-[21px] leading-[1.42] tracking-[-0.015em] text-pretty">{{ $review->review_text }}</blockquote>
                            <figcaption class="text-muted">{{ $review->reviewer_name }}</figcaption>
                        </figure>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection
