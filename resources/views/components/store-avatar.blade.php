@props(['store'])

<span {{ $attributes->class('avatar text-lg') }} aria-hidden="true">
    @if($logo = $store->logoUrl())
        <img src="{{ $logo }}" alt="" class="size-full object-cover">
    @else
        {{ mb_strtoupper(mb_substr($store->store_name, 0, 1)) }}
    @endif
</span>
