@props(['label', 'value'])

<div class="flex flex-col gap-1 bg-surface px-5 py-5">
    <span class="text-[14.5px] text-muted">{{ $label }}</span>
    <span class="display text-4xl !leading-[1.1] !tracking-[-0.03em]">{{ is_numeric($value) ? \App\Utils\Format::number($value) : $value }}</span>
    <span class="text-[14.5px] text-muted">{{ $slot }}</span>
</div>
