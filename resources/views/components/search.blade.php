{{-- filter verilirse sayfadaki listeyi süzer, verilmezse sunucuda arar --}}
@props(['label', 'placeholder' => '', 'filter' => null])

@php $tag = $filter ? 'div' : 'form'; @endphp

<{{ $tag }} @if(! $filter) method="GET" role="search" @endif {{ $attributes->class('relative w-full max-w-[460px] min-w-0') }}>
    <span class="pointer-events-none absolute top-[15px] start-3.5 text-muted"><x-icon name="search" /></span>
    <input type="search" aria-label="{{ $label }}" placeholder="{{ $placeholder }}" class="input !ps-11"
        @if($filter) data-filter="{{ $filter }}" @else name="search" value="{{ request('search') }}" @endif>
    {{ $slot }}
</{{ $tag }}>
