@props(['tier'])

@php [$tone, $text] = ['silver' => ['blue', __('Silver')], 'gold' => ['yellow', __('Gold')]][$tier] ?? [null, __('Bronze')]; @endphp

<x-chip :tone="$tone" icon="star">{{ $text }}</x-chip>
