{{-- Anahtar: ön ek renkli, kalanı dörderli --}}
@props(['value'])

@php
    $dash = strrpos($value, '-');
    $prefix = $dash === false ? '' : substr($value, 0, $dash);
    $rest = $dash === false ? $value : substr($value, $dash + 1);
@endphp

<span {{ $attributes->class('font-mono text-[12.5px] tracking-tight [overflow-wrap:anywhere]') }} title="{{ $value }}">@if($prefix)<span class="text-highlight">{{ $prefix }}</span> @endif{{ trim(chunk_split($rest, 4, ' ')) }}</span>
