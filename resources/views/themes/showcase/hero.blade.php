{{-- Solda başlık ve anahtar alanı, sağda yelpaze gibi duran kapaklar --}}
@php $stickers = $games->filter(fn ($account) => $account->steam_app_id || $account->custom_cover_url)->take(3); @endphp
<section @class(['grid gap-5', 'lg:grid-cols-[1.45fr_1fr]' => $stickers->isNotEmpty()])>
    <div class="box box-lg box-sun flex flex-col justify-between gap-10">
        <div class="flex flex-col gap-[18px]">
            <x-hero-title :text="$title" limit="30" word="13" />
            @if($text ?? null)
                <p class="max-w-[520px] text-[19px] leading-[1.45] text-pretty">{{ $text }}</p>
            @endif
        </div>
        <div>
            @include('includes.key-form', ['stacked' => isset($text)])
            @if(($lastGames ?? null) !== null)
                <a href="{{ route('customer.account-details') }}" class="mt-2 inline-flex min-h-11 items-center gap-2 font-bold underline underline-offset-4">{{ __('Continue where you left off') }}<x-icon name="arrow" size="16" /></a>
            @endif
        </div>
    </div>
    @if($stickers->isNotEmpty())
        <div class="sticker-stage" aria-hidden="true">
            @foreach($stickers as $account)
                <x-cover :account="$account" :titled="false" class="sticker !absolute !w-[44%]" />
            @endforeach
        </div>
    @endif
</section>
