{{-- Hesap sayfasının altındaki bilgiler. notes: mağazanın hesap notu da burada görünür --}}
<div class="account-cards">
    @if(($notes ?? false) && $slot?->account->notes)
        <div class="card is-note"><x-heading size="card-title" class="whitespace-pre-line" :sub="$slot->account->notes">{{ __('Note from the store') }}</x-heading></div>
    @endif
    @foreach($notifications as $notice)
        <div class="card"><x-heading size="card-title" class="whitespace-pre-line" :sub="$notice->content">{{ $notice->title }}</x-heading></div>
    @endforeach
    @foreach($storeEvents as $event)
        <div class="card"><x-heading size="card-title" class="whitespace-pre-line" :sub="$event->content">{{ $event->title }}</x-heading></div>
    @endforeach
    @foreach($predefinedEvents as $event)
        <div class="card"><x-heading size="card-title" :sub="__($event->description)">{{ __($event->title) }}</x-heading></div>
    @endforeach
    <div class="card flex flex-col items-start gap-3.5">
        <x-heading size="card-title" :sub="__('Report the problem to the store. Your account details are added for you.')">{{ __('Cannot get in?') }}</x-heading>
        <a href="{{ route('customer.report', $slot ? ['account' => $slot->account_id] : []) }}" class="btn btn-secondary"><x-icon name="flag" />{{ __('Report a problem') }}</a>
    </div>
    @if($code->store->contactLinks())
        <div class="card flex flex-col items-start gap-3.5">
            <x-heading size="card-title" :sub="__('For questions about your purchase.')">{{ __('Contact :store', ['store' => $code->store->store_name]) }}</x-heading>
            <x-store-contact :store="$code->store" />
        </div>
    @endif
</div>
