{{-- Oyun kapağı: özel görsel, yoksa Steam kapağı, o da yoksa oyunun adı yazan düz kapak --}}
@props(['account' => null, 'title' => null, 'titled' => true])

@php
    $title ??= $account?->title;
    $custom = $account?->custom_cover_url;
    $steam = $account?->steam_app_id ? 'https://cdn.cloudflare.steamstatic.com/steam/apps/'.rawurlencode($account->steam_app_id) : null;
    $src = $custom ?: ($steam ? $steam.'/library_600x900_2x.jpg' : null);
    $isVideo = $custom && preg_match('/\.(webm|mp4|ogg)(\?.*)?$/i', $custom);
    $colors = ['#16404d', '#8e1f2b', '#0e5a6b', '#3b2a6b', '#28174a', '#1d4a30', '#7a3320'];
    $color = $colors[crc32((string) $title) % count($colors)];
@endphp

<span {{ $attributes->class('relative block aspect-[2/3] w-full overflow-hidden rounded-lg') }} style="background: {{ $color }}">
    @if($titled)
        <span class="display absolute inset-x-0 bottom-0 p-[8%] text-[clamp(13px,2.2vw,22px)] leading-tight text-white/90 [overflow-wrap:anywhere]">{{ $title }}</span>
    @endif
    @if($isVideo)
        <video autoplay muted loop playsinline class="absolute inset-0 size-full object-cover"><source src="{{ $custom }}"></video>
    @elseif($src)
        <img src="{{ $src }}" alt="{{ $title }}" loading="lazy" data-cover @if(! $custom) data-fallback="{{ $steam }}/header.jpg" @endif
            class="absolute inset-0 size-full object-cover">
    @endif
</span>
