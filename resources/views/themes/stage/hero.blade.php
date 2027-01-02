{{-- Ekranı kaplayan görsel ve anahtar alanı. slides: görseli olan oyunlar; x-data="slideshow" içinde kullanılır --}}
<section class="stage-hero">
    @foreach($slides as $account)
        <div data-slide="{{ $loop->index }}" @class(['stage-slide', 'is-on' => $loop->first]) :class="{ 'is-on': current === {{ $loop->index }} }"><x-art :account="$account" :later="! $loop->first" :lazy="false" /></div>
    @endforeach
    <div class="stage-shade" aria-hidden="true"></div>

    <div class="wrap relative flex flex-col gap-9 pt-36 pb-11">
        <div class="flex max-w-[760px] flex-col gap-[18px]">
            <h1 class="hero-title">{{ $title }}</h1>
            @if($text ?? null)
                <p class="max-w-[520px] text-[19px] leading-normal text-[#d5dcea] text-pretty">{{ $text }}</p>
            @endif
        </div>

        <div class="flex flex-wrap items-end justify-between gap-8">
            <div class="max-w-[690px] min-w-0 flex-[1_1_420px]">
                @include('includes.key-form', ['stacked' => isset($text)])
                @if(($lastGames ?? null) !== null)
                    <a href="{{ route('customer.account-details') }}" class="link mt-2 inline-flex min-h-11 items-center gap-2 font-semibold">{{ __('Continue where you left off') }}<x-icon name="arrow" size="16" /></a>
                @endif
            </div>
            @if($slides->count() > 1)
                <div class="flex gap-2.5">
                    @foreach($slides as $account)
                        <button type="button" class="stage-thumb" @click="pick({{ $loop->index }})" :aria-pressed="current === {{ $loop->index }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}" aria-label="{{ $account->title }}"><x-cover :account="$account" :titled="false" class="!rounded-none" /></button>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</section>
