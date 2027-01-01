@props(['sub' => null, 'size' => 'text-xl'])

<div {{ $attributes->class('flex min-w-0 flex-col gap-1') }}>
    <h2 class="display {{ $size }}">{{ $slot }}</h2>
    @if($sub)
        <p class="text-[15px] leading-normal text-muted text-pretty">{{ $sub }}</p>
    @endif
</div>
