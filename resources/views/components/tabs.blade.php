{{-- Listeyi süzen sekmeler. items: [metin, adres, seçili mi] --}}
@props(['items', 'label'])

<nav aria-label="{{ $label }}" class="flex flex-wrap gap-2">
    @foreach($items as [$text, $url, $active])
        <a href="{{ $url }}" @if($active) aria-current="true" @endif class="inline-flex min-h-11 items-center rounded-lg border px-4 text-[15px] font-[650] {{ $active ? 'border-brass bg-brass text-ink' : 'border-line hover:bg-surface-2' }}">{{ $text }}</a>
    @endforeach
</nav>
