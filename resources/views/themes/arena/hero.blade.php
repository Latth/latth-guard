{{-- Dev başlık ve anahtar alanı; yanında bir oyunun görseli --}}
@php $pictured = $games->first(fn ($account) => $account->wideCovers()); @endphp
<section class="arena-hero">
    <div class="arena-slab">
        <x-hero-title :text="$title" />
        <div class="flex max-w-[620px] flex-col gap-5">
            @if($text ?? null)
                <p class="max-w-[540px] text-xl leading-[1.4] font-[550] text-pretty">{{ $text }}</p>
            @endif
            @include('includes.key-form', ['stacked' => isset($text)])
            @if(($lastGames ?? null) !== null)
                <a href="{{ route('customer.account-details') }}" class="link inline-flex min-h-11 items-center gap-2 self-start font-bold">{{ __('Continue where you left off') }}<x-icon name="arrow" size="16" /></a>
            @endif
        </div>
    </div>
    <div class="arena-art" aria-hidden="true"><x-art :account="$pictured" :lazy="false" /></div>
</section>
