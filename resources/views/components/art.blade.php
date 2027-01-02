{{-- Oyunun geniş görseli; temaların arka planları için. Yüklenemezse altındaki renk kalır. later: slideshow sırası gelince yükler --}}
@props(['account' => null, 'later' => false, 'lazy' => true])

@if($urls = $account?->wideCovers())
    <img {{ $later ? 'data-src' : 'src' }}="{{ $urls[0] }}" alt="" data-cover data-fallback="{{ implode(' ', str_replace(' ', '%20', array_slice($urls, 1))) }}" @if($lazy) loading="lazy" @endif {{ $attributes->class('art') }}>
@endif
