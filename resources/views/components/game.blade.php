{{-- Küçük kapak ve oyun adı; tablo ve listeler için --}}
@props(['account' => null, 'title' => null, 'sub' => null])

<span class="flex min-w-0 items-center gap-3">
    <x-cover :account="$account" :title="$title" :titled="false" class="!w-9 shrink-0 !rounded" />
    <span class="flex min-w-0 flex-col">
        <span class="font-[650]">{{ $title ?? $account?->title }}</span>
        @if($sub)
            <span class="text-[13.5px] text-muted [overflow-wrap:anywhere]">{{ $sub }}</span>
        @endif
    </span>
</span>
