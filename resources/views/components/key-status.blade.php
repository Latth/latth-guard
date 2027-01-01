@props(['key'])

@if($key->isDisabled())
    <x-chip tone="red">{{ __('Disabled') }}</x-chip>
@elseif($key->isOutdated())
    <x-chip tone="red">{{ __('Expired') }}</x-chip>
@elseif($key->first_use)
    <x-chip tone="green">{{ __('Active') }}</x-chip>
@else
    <x-chip>{{ __('Not used') }}</x-chip>
@endif
