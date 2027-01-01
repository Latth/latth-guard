@props(['title'])

<div {{ $attributes->class('rounded-[14px] border-2 border-dashed border-dash px-6 py-10 text-center') }}>
    <p class="display text-xl">{{ $title }}</p>
    <div class="mt-2 text-muted">{{ $slot }}</div>
</div>
