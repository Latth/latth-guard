{{-- Yanıt bekleyen bayi başvurusu --}}
@props(['application'])

<div class="card flex flex-wrap items-center gap-4">
    <span class="avatar !size-[46px] !bg-coral text-xl" aria-hidden="true">{{ mb_strtoupper(mb_substr($application->store_name, 0, 1)) }}</span>
    <div class="min-w-0 flex-[1_1_240px] [overflow-wrap:anywhere]">
        <strong class="text-[17px]">{{ $application->store_name }}</strong>
        <span class="text-[14.5px] text-muted">{{ $application->admin_email }}, {{ \App\Utils\Format::ago($application->created_at) }}</span>
        @if($application->message)<p class="mt-1 whitespace-pre-line">{{ $application->message }}</p>@endif
    </div>
    <div class="flex gap-2">
        <form method="POST" action="{{ route('superadmin.dealers.approve', $application) }}" data-once>@csrf<button type="submit" class="btn btn-primary"><x-icon name="check" />{{ __('Approve') }}</button></form>
        <form method="POST" action="{{ route('superadmin.dealers.reject', $application) }}" data-confirm="{{ __('Reject the application of :name?', ['name' => $application->store_name]) }}">@csrf<button type="submit" class="btn btn-danger">{{ __('Reject') }}</button></form>
    </div>
</div>
