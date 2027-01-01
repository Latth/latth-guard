{{-- Mağazanın iletişim düğmeleri; mağaza hiç bilgi girmediyse boştur. --}}
@props(['store'])

@if($links = $store->contactLinks())
    <div {{ $attributes->class('flex min-w-0 flex-wrap gap-2.5') }}>
        @foreach($links as [$icon, $text, $url])
            <a href="{{ $url }}" @unless(str_starts_with($url, 'mailto:')) target="_blank" rel="noopener nofollow" @endunless class="btn btn-secondary min-h-11 max-w-full"><x-icon :name="$icon" /><span class="truncate">{{ $text }}</span></a>
        @endforeach
    </div>
@endif
