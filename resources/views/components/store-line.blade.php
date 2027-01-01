@props(['store'])

<span class="flex min-w-0 items-center gap-3">
    <x-store-avatar :store="$store" class="!size-[38px]" />
    <span class="min-w-0">
        <strong class="block font-[650] [overflow-wrap:anywhere]">{{ $store->store_name }}</strong>
        <span class="block text-sm text-muted [overflow-wrap:anywhere]">{{ $store->admin_email }}{{ $slot }}</span>
    </span>
</span>
