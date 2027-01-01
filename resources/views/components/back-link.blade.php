@props(['href'])

<a href="{{ $href }}" class="inline-flex min-h-11 items-center gap-2 text-[15px] font-semibold text-muted hover:text-fg"><x-icon name="back" size="16" />{{ $slot }}</a>
