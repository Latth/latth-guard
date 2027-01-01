@props(['tone' => null, 'icon' => null])

@php $icon ??= ['green' => 'check', 'red' => 'x', 'yellow' => 'clock'][$tone] ?? null; @endphp

<span {{ $attributes->class(['chip', "chip-{$tone}" => $tone]) }}>@if($icon)<x-icon :name="$icon" size="13" />@endif{{ $slot }}</span>
