@extends('layouts.panel')

@php use App\Utils\Format; @endphp

@section('title', trans_choice('{0} No codes requested today|{1} :count code requested today|[2,*] :count codes requested today', $codesTakenToday))
@section('subtitle', __('The last 24 hours of :store.', ['store' => $user->store_name]))

@section('actions')
    <a href="{{ route('customer.store-landing', $user->slug) }}" class="btn btn-secondary"><x-icon name="store" />{{ __('My store page') }}</a>
    <a href="{{ route('store.create-codes') }}" class="btn btn-primary"><x-icon name="plus" />{{ __('Generate keys') }}</a>
@endsection

@section('content')
    @foreach($notices as $notice)
        <div class="flex gap-3 rounded-xl border border-line px-5 py-4">
            <x-icon name="bell" size="20" class="mt-0.5 text-ice" />
            <p class="min-w-0 [overflow-wrap:anywhere]"><strong>{{ $notice->title }}</strong><span class="block whitespace-pre-line text-muted">{{ $notice->content }}</span></p>
        </div>
    @endforeach

    <div class="stats">
        <x-stat :label="__('Total keys')" :value="$totalCodes">{{ __(':count used, :percent%', ['count' => Format::number($totalUsedCodes), 'percent' => round($percentageUsedCodes)]) }}</x-stat>
        <x-stat :label="__('Active in the last 24 hours')" :value="$last24Hours">{{ trans_choice('game|games', $last24Hours) }}</x-stat>
        <x-stat :label="__('Accounts')" :value="$totalAccounts">{{ trans_choice(':count needs its own key|:count need their own key', $hiddenAccounts) }}</x-stat>
        <x-stat :label="__('Open reports')" :value="$openReports"><a href="{{ route('store.accounts.reports') }}" class="link">{{ __('See the reports') }}</a></x-stat>
    </div>

    <div class="grid items-start gap-6 xl:grid-cols-[1.8fr_1fr]">
        <section class="flex min-w-0 flex-col gap-3.5">
            <x-heading>{{ __('Best sellers') }}</x-heading>
            @if($topGames->isEmpty())
                <x-empty :title="__('No sales yet')">{{ __('Games appear here when customers start using their keys.') }}</x-empty>
            @else
                <div class="table-wrap">
                    <table class="data-table">
                        <caption class="sr-only">{{ __('Best sellers') }}</caption>
                        <thead><tr><th scope="col">{{ __('Game') }}</th><th scope="col" class="end">{{ __('Sales') }}</th><th scope="col" class="w-2/5">{{ __('Share') }}</th></tr></thead>
                        <tbody>
                            @foreach($topGames as $game)
                                <tr>
                                    <th scope="row"><x-game :account="$game->account" :title="$game->title" /></th>
                                    <td class="end max-md:!ms-0">{{ Format::number($game->sales) }}</td>
                                    <td class="max-md:flex-1">
                                        <span class="flex items-center gap-2.5">
                                            <span class="bar flex-1" aria-hidden="true"><span style="width: {{ round($game->sales / $topGames->first()->sales * 100) }}%"></span></span>
                                            <span class="min-w-11 text-end">{{ Format::percent($game->share) }}</span>
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section class="flex min-w-0 flex-col gap-3.5">
            <x-heading>{{ __('Sell more') }}</x-heading>
            <div class="card flex flex-col gap-[22px]">
                @foreach($suggestions as [$icon, $title, $text, $route])
                    <a href="{{ route($route) }}" class="flex gap-3.5 hover:text-brass">
                        <x-icon :name="$icon" size="20" class="mt-0.5 text-brass" />
                        <span><strong class="block font-[680]">{{ $title }}</strong><span class="text-[15px] text-muted">{{ $text }}</span></span>
                    </a>
                @endforeach
            </div>
        </section>
    </div>

    <section class="flex flex-col gap-3.5">
        <div class="flex items-center justify-between gap-3">
            <x-heading>{{ __('Recent activity') }}</x-heading>
            <a href="{{ route('store.codes') }}" class="link inline-flex min-h-11 items-center font-[650]">{{ __('All keys') }}</a>
        </div>
        @if($recentCodes->isEmpty())
            <x-empty :title="__('No codes requested yet')">{{ __('When a customer gets a code, you see it here.') }}</x-empty>
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <caption class="sr-only">{{ __('Recent activity') }}</caption>
                    <thead><tr><th scope="col">{{ __('Key') }}</th><th scope="col">{{ __('Game') }}</th><th scope="col">{{ __('Date') }}</th><th scope="col">{{ __('Status') }}</th><th scope="col" class="end">{{ __('Last code') }}</th></tr></thead>
                    <tbody>
                        @foreach($recentCodes as $code)
                            @php
                                $slot = $code->slot;
                                // İki girişli oyunda kodun hangisine ait olduğu yazılır
                                $login = $slot->account?->linkedLogin ? $slot->account->logins()->get($code->login) : null;
                            @endphp
                            <tr>
                                <th scope="row"><a href="{{ route('store.codes.edit', $slot->licenseKey) }}"><x-key-text :value="$slot->licenseKey->use_key" /></a></th>
                                <td class="wide"><x-game :account="$slot->account" :title="$slot->used_game" :sub="$login?->serviceName()" /></td>
                                <td class="text-[14.5px] text-muted">{{ Format::ago($code->taken_at) }}</td>
                                <td><x-key-status :key="$slot->licenseKey" /></td>
                                <td class="end font-mono text-sm">{{ $code->code ?? '2FA' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
