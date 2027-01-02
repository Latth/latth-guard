{{-- Mağaza adı Sade temada yalnızca mağazanın kendi sayfalarında görünür --}}
@extends('layouts.customer', ['brandStore' => $look->isPlain() ? null : $code->store])

@section('title', __('Pick a game'))

@section('content')
    @php
        $selected = $accounts->whereIn('id', $boundAccountIds);
        $available = $accounts->whereNotIn('id', $boundAccountIds);
        $free = $code->max_accounts - $slotCount;
    @endphp

    <div class="mb-8 flex flex-wrap items-end justify-between gap-5">
        <div>
            <h1 class="page-title mb-2">{{ $slotCount ? __('What is next?') : __('Pick your game') }}</h1>
            <p class="text-[17px] text-muted">{{ trans_choice('Your key opens :count game.|Your key opens :count games.', $code->max_accounts) }} @if($code->max_accounts > 1){{ trans_choice('You can still pick :count.|You can still pick :count.', $free) }}@endif</p>
        </div>
        @if($code->max_accounts > 1)
            <div role="img" aria-label="{{ __(':done of :total games picked', ['done' => $slotCount, 'total' => $code->max_accounts]) }}" class="flex flex-wrap gap-2">
                @for($i = 0; $i < $code->max_accounts; $i++)
                    <span class="grid h-9 w-[54px] place-items-center rounded-md border-2 {{ $i < $slotCount ? 'border-brass bg-brass text-ink' : 'border-dashed border-dash' }}">@if($i < $slotCount)<x-icon name="check" />@endif</span>
                @endfor
            </div>
        @endif
    </div>

    @if($selected->isNotEmpty())
        <h2 class="display mb-3.5 text-xl">{{ __('Your picks') }}</h2>
        <div class="mb-10 grid gap-3.5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($selected as $account)
                <a href="{{ route('customer.account-details', ['account' => $account->id]) }}" class="flex items-center gap-4 rounded-xl border border-line bg-surface p-3 hover:bg-surface-2">
                    <x-cover :account="$account" :titled="false" class="!w-[58px] shrink-0 !rounded-md" />
                    <span class="flex-1"><strong class="block text-[17px] font-[680]">{{ $account->title }}</strong><span class="text-[14.5px] text-muted">{{ $account->platform_name }}</span></span>
                    <x-icon name="arrow" class="me-2 text-highlight" />
                </a>
            @endforeach
        </div>
    @endif

    <div class="mb-5 flex flex-wrap items-center justify-between gap-3.5">
        <h2 class="display text-xl">{{ __('Available games') }}</h2>
        @if($available->count() > 5)
            <x-search :label="__('Search games')" :placeholder="__('Type a game name')" filter="#games" />
        @endif
    </div>

    <div id="games" class="grid grid-cols-2 gap-x-5 gap-y-6 sm:grid-cols-3 lg:grid-cols-5">
        @foreach($available as $account)
            <article class="flex min-w-0 flex-col gap-2.5" data-filter-text="{{ $account->title }}">
                <x-cover :account="$account" />
                <div class="flex flex-1 flex-col gap-0.5">
                    <h3 class="font-[650]">{{ $account->title }}</h3>
                    <span class="text-sm text-muted">{{ $account->platform_name }}</span>
                </div>
                <form method="POST" action="{{ route('customer.bind-game') }}" data-once data-confirm="{{ __('Add :game to your key? You cannot change it later.', ['game' => $account->title]) }}">
                    @csrf
                    <input type="hidden" name="code" value="{{ $code->use_key }}">
                    <input type="hidden" name="account_id" value="{{ $account->id }}">
                    <button type="submit" class="btn btn-secondary w-full">{{ __('Pick this') }}</button>
                </form>
            </article>
        @endforeach
    </div>
    <p id="games-empty" @if($available->isNotEmpty()) hidden @endif class="text-muted">{{ __('No games found.') }}</p>
@endsection
