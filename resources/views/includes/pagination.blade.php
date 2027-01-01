@if($paginator->total() > 0)
    <nav aria-label="{{ __('Pages') }}" class="flex flex-wrap items-center justify-between gap-3 text-[15px] text-muted">
        <span>{{ __(':first-:last of :total', ['first' => $paginator->firstItem(), 'last' => $paginator->lastItem(), 'total' => \App\Utils\Format::number($paginator->total())]) }}</span>
        @if($paginator->hasPages())
            <span class="flex flex-wrap gap-1.5">
                @foreach($elements as $element)
                    @if(is_string($element))
                        <span class="self-center px-1">…</span>
                    @else
                        @foreach($element as $page => $url)
                            <a href="{{ $url }}" aria-label="{{ __('Page :number', ['number' => $page]) }}" @if($page === $paginator->currentPage()) aria-current="page" @endif
                                class="grid min-h-11 min-w-11 place-items-center rounded-lg border px-2 font-[650] text-fg {{ $page === $paginator->currentPage() ? 'border-brass bg-surface-2' : 'border-line hover:bg-surface-2' }}">{{ $page }}</a>
                        @endforeach
                    @endif
                @endforeach
            </span>
        @endif
    </nav>
@endif
