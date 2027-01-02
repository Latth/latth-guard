{{-- Bir temanın resmi, adı ve düğmeleri (slot) --}}
@props(['theme', 'on' => false])

<article @class(['theme-card', 'is-on' => $on])>
    <img src="{{ $theme->preview() }}" alt="{{ __('A store page with the :name theme', ['name' => $theme->label()]) }}" width="1080" height="600" loading="lazy">
    <div class="flex flex-wrap items-center justify-between gap-x-5 gap-y-3.5 border-t border-line px-5 pt-[18px] pb-5">
        <div class="min-w-0 flex-[1_1_210px]">
            <h2 class="display flex flex-wrap items-center gap-2.5 text-xl">{{ $theme->label() }}@if($on)<x-chip tone="green" class="tracking-normal [font-stretch:100%]">{{ __('In use') }}</x-chip>@endif</h2>
            <p class="mt-0.5 text-[15px] leading-normal text-muted">{{ $theme->description() }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">{{ $slot }}</div>
    </div>
</article>
