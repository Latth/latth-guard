@extends('layouts.customer', ['brandStore' => $store])

@section('title', __('Games').' - '.$store->store_name)

@section('content')
    <div class="mb-8 flex flex-wrap items-end justify-between gap-5">
        <div>
            <h1 class="page-title mb-2">{{ __('Games') }}</h1>
            <p class="text-[17px] text-muted">{{ trans_choice(':count game|:count games', $accounts->count()) }}@if($accounts->contains('show_for_all', 0)). {{ __('Locked games open only with their own key.') }}@endif</p>
        </div>
        @if($accounts->isNotEmpty())
            <x-search :label="__('Search games')" :placeholder="__('Type a game name')" filter="#games" />
        @endif
    </div>

    <div id="games" class="grid grid-cols-2 gap-x-5 gap-y-7 sm:grid-cols-3 lg:grid-cols-5">
        @foreach($accounts as $account)
            <article class="flex min-w-0 flex-col gap-2.5" data-filter-text="{{ $account->title }}">
                <x-cover :account="$account" />
                <div>
                    <h2 class="font-[650]">{{ $account->title }}</h2>
                    <div class="flex flex-wrap items-center justify-between gap-2 text-sm text-muted">{{ $account->platform_name }}
                        @unless($account->show_for_all)<x-chip tone="yellow" icon="lock">{{ __('Own key') }}</x-chip>@endunless
                    </div>
                </div>
            </article>
        @endforeach
    </div>
    <p id="games-empty" @if($accounts->isNotEmpty()) hidden @endif class="text-muted">{{ __('No games found.') }}</p>
@endsection
