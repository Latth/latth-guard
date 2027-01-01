@props(['store'])

<span {{ $attributes->class('avatar text-lg') }} aria-hidden="true">
    @if($store->img_url)
        <img src="{{ $store->img_url }}" alt="" class="size-full object-cover">
    @else
        {{ mb_strtoupper(mb_substr($store->store_name, 0, 1)) }}
    @endif
</span>
