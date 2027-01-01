@props(['action', 'confirm', 'label'])

<form method="POST" action="{{ $action }}" data-confirm="{{ $confirm }}" class="inline-flex">
    @csrf
    @method('DELETE')
    @if($slot->isNotEmpty())
        <button type="submit" {{ $attributes->class('btn btn-danger') }}><x-icon name="trash" />{{ $slot }}</button>
    @else
        <button type="submit" class="icon-btn icon-btn-danger" aria-label="{{ $label }}" title="{{ $label }}"><x-icon name="trash" /></button>
    @endif
</form>
