{{-- Panoya kopyalar. İçerik verilirse yazılı düğme, verilmezse ikon düğmesi olur. --}}
@props(['value', 'label' => null])

@if($slot->isNotEmpty())
    <button type="button" data-copy="{{ $value }}" data-copied="{{ __('Copied') }}" {{ $attributes->class('btn') }}>
        <x-icon name="copy" class="when-idle" /><x-icon name="check" class="when-copied" /><span data-copy-label aria-live="polite">{{ $slot }}</span>
    </button>
@else
    <button type="button" data-copy="{{ $value }}" aria-label="{{ $label }}" title="{{ $label }}" {{ $attributes->class('icon-btn') }}>
        <x-icon name="copy" class="when-idle" /><x-icon name="check" class="when-copied text-mint" />
    </button>
@endif
