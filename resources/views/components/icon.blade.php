{{-- Çizgi ikonlar. Kullanım: <x-icon name="key" :size="18" /> --}}
@props(['name', 'size' => 18])

@php
$paths = [
    'arrow' => '<path d="M4 12h15M13 6l6 6-6 6"/>',
    'back' => '<path d="M20 12H5M11 6l-6 6 6 6"/>',
    'bell' => '<path d="M6 16.5V11a6 6 0 0 1 12 0v5.5l1.5 1.5h-15zM10 21h4"/>',
    'bolt' => '<path d="M13 3 5 13.5h6L10 21l8.5-11H12z"/>',
    'chart' => '<path d="M4 20V10M10 20V4M16 20v-7M21 20H3"/>',
    'chat' => '<path d="M4 5h16v11h-8l-4.5 4v-4H4zM8 9.5h8M8 12.5h5"/>',
    'check' => '<path d="m4.5 12.5 5 5 10-11"/>',
    'clock' => '<circle cx="12" cy="12" r="8.5"/><path d="M12 7v5.5l3.5 2"/>',
    'code' => '<path d="m8 7-5 5 5 5M16 7l5 5-5 5M13.5 4.5l-3 15"/>',
    'copy' => '<rect x="8.5" y="8.5" width="12" height="12" rx="2"/><path d="M15.5 8.5v-3a2 2 0 0 0-2-2h-8a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h3"/>',
    'down' => '<path d="M12 4v11M7 10.5l5 5 5-5M4 20h16"/>',
    'edit' => '<path d="M4 20h4L19.5 8.5l-4-4L4 16zM13 7l4 4"/>',
    'eye' => '<path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12z"/><circle cx="12" cy="12" r="2.8"/>',
    'file' => '<path d="M6 3h8l4 4v14H6zM14 3v4h4M9 12h6M9 16h6"/>',
    'flag' => '<path d="M5 21V4M5 4.5h13l-2.5 4 2.5 4H5"/>',
    'gift' => '<path d="M4 11h16v9H4zM3 7h18v4H3zM12 7v13M12 7S10.5 3 8 3 5.5 7 8.5 7zM12 7s1.5-4 4-4 2.5 4-.5 4z"/>',
    'globe' => '<circle cx="12" cy="12" r="8.5"/><path d="M3.5 12h17M12 3.5c5 5 5 12 0 17M12 3.5c-5 5-5 12 0 17"/>',
    'home' => '<path d="M4 11 12 4l8 7v9h-5.5v-5.5h-5V20H4z"/>',
    'key' => '<circle cx="8" cy="15" r="4.5"/><path d="M11.3 11.7 20 3M16 7l3 3M13.5 9.5l2 2"/>',
    'layers' => '<path d="m12 3.5 9 5-9 5-9-5zM3 13l9 5 9-5"/>',
    'link' => '<path d="M10 14a4 4 0 0 0 5.7 0l3.5-3.5a4 4 0 0 0-5.7-5.7L12 6.3M14 10a4 4 0 0 0-5.7 0l-3.5 3.5a4 4 0 0 0 5.7 5.7l1.5-1.5"/>',
    'lock' => '<rect x="5" y="10.5" width="14" height="10" rx="2"/><path d="M8 10.5V7.5a4 4 0 0 1 8 0v3"/>',
    'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3.5 7 8.5 6 8.5-6"/>',
    'mega' => '<path d="M4 10v4h3l8 4.5v-13L7 10zM18.5 9.5a4 4 0 0 1 0 5M7.5 14l1.5 6"/>',
    'out' => '<path d="M10 4H5v16h5M14 8l4 4-4 4M18 12H9"/>',
    'palette' => '<path d="M12 3.5a8.5 8.5 0 1 0 0 17c1.5 0 2-1 1.6-2.2-.5-1.5.4-2.8 2-2.8h2.2a2.7 2.7 0 0 0 2.7-2.7c0-5.1-3.8-9.3-8.5-9.3zM7.5 12h.01M10 8h.01M14.5 8h.01"/>',
    'pad' => '<path d="M7 7h10a5 5 0 0 1 4.9 5.9l-.6 3.2a2.6 2.6 0 0 1-4.5 1.2L14.7 15H9.3l-2.1 2.3a2.6 2.6 0 0 1-4.5-1.2l-.6-3.2A5 5 0 0 1 7 7z"/><path d="M8 10v3M6.5 11.5h3M16 10.5h.01M17.5 12.5h.01"/>',
    'plus' => '<path d="M12 5v14M5 12h14"/>',
    'qr' => '<path d="M4 9V5a1 1 0 0 1 1-1h4M15 4h4a1 1 0 0 1 1 1v4M20 15v4a1 1 0 0 1-1 1h-4M9 20H5a1 1 0 0 1-1-1v-4M8 8h3v3H8zM14 14h2v2h-2zM13 8h3v3h-3zM8 13h3v3H8z"/>',
    'ref' => '<path d="M20 11a8 8 0 0 0-14-4.5L4 8.5M4 4v4.5h4.5M4 13a8 8 0 0 0 14 4.5l2-2M20 20v-4.5h-4.5"/>',
    'search' => '<circle cx="10.5" cy="10.5" r="6.5"/><path d="m15.5 15.5 5 5"/>',
    'shield' => '<path d="M12 3 4.5 6v5.5c0 4.6 3.1 8 7.5 9.5 4.4-1.5 7.5-4.9 7.5-9.5V6z"/><path d="m9 12 2.2 2.2L15.3 10"/>',
    'sliders' => '<path d="M4 7h9M17 7h3M4 17h3M11 17h9"/><circle cx="15" cy="7" r="2"/><circle cx="9" cy="17" r="2"/>',
    'star' => '<path d="m12 3.5 2.6 5.4 5.9.8-4.3 4.1 1 5.9L12 16.9l-5.2 2.8 1-5.9-4.3-4.1 5.9-.8z"/>',
    'store' => '<path d="M4 10v10h16V10M2.5 9.5 5 4h14l2.5 5.5a3 3 0 0 1-5.5.8 3.3 3.3 0 0 1-4 1 3.3 3.3 0 0 1-4-1 3 3 0 0 1-5.5-.8zM9.5 20v-5h5v5"/>',
    'trash' => '<path d="M4 7h16M9 7V4h6v3M6.5 7l1 13h9l1-13M10 11v5M14 11v5"/>',
    'user' => '<circle cx="12" cy="8" r="4"/><path d="M4.5 20.5c.8-4 3.8-6 7.5-6s6.7 2 7.5 6"/>',
    'users' => '<circle cx="9" cy="8.5" r="3.5"/><path d="M2.5 20c.6-3.6 3-5.5 6.5-5.5s5.9 1.9 6.5 5.5M15.5 5.3a3.5 3.5 0 0 1 0 6.4M18 14.9c2 .8 3.1 2.5 3.5 5.1"/>',
    'x' => '<path d="m6 6 12 12M18 6 6 18"/>',
];
@endphp

<svg aria-hidden="true" width="{{ $size }}" height="{{ $size }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" {{ $attributes->class(['shrink-0', 'rtl:-scale-x-100' => in_array($name, ['arrow', 'back', 'out'], true)]) }}>{!! $paths[$name] !!}</svg>
