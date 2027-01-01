{{-- Tıklanınca hemen kaydeden açma kapama düğmesi --}}
@props(['action', 'on', 'label', 'method' => 'POST'])

<form method="POST" action="{{ $action }}" class="inline-flex" data-once>
    @csrf
    @method($method)
    {{ $slot }}
    <button type="submit" role="switch" aria-checked="{{ $on ? 'true' : 'false' }}" aria-label="{{ $label }}" title="{{ $label }}" class="switch my-[7px]"></button>
</form>
