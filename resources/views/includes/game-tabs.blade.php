{{-- Anahtarla açılan oyunlar arasında geçiş; tek oyun varsa ve yenisi eklenemezse görünmez --}}
@if($slots->count() > 1 || $code->freeSlots() > 0)
    <nav aria-label="{{ __('Your games') }}" class="game-tabs">
        @foreach($slots as $item)
            <a href="{{ route('customer.account-details', ['account' => $item->account_id]) }}" @if($item->is($slot)) aria-current="page" @endif class="game-tab">
                <x-cover :account="$item->account" :titled="false" class="!w-[30px] shrink-0 !rounded-sm" />{{ $item->account->title }}
            </a>
        @endforeach
        @if($code->freeSlots() > 0)
            <a href="{{ route('customer.game-select') }}" class="game-tab game-tab-add"><x-icon name="plus" size="17" class="text-highlight" />{{ __('Add a game') }}</a>
        @endif
    </nav>
@endif
