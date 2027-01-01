@extends('layouts.panel')

@php
    use App\Utils\Format;

    $limit = $dealer->max_generate;
    $tiers = ['' => __('Everyone'), 'bronze' => __('Bronze and up'), 'silver' => __('Silver and up'), 'gold' => __('Gold only')];
@endphp

@section('title', $dealer->store_name)
@section('subtitle', __(':email, dealer since :date.', ['email' => $dealer->admin_email, 'date' => Format::date($dealer->created_at)]))

@section('actions')
    <x-back-link :href="route('superadmin.dealers')">{{ __('Dealers') }}</x-back-link>
@endsection

@section('content')
    <div class="stats">
        <x-stat :label="__('Keys generated')" :value="$dealer->generated_count">{{ __(':count this month', ['count' => Format::number($keysThisMonth)]) }}</x-stat>
        <x-stat :label="__('Quota left')" :value="$limit === null ? '∞' : max(0, $limit - $dealer->generated_count)">{{ $limit === null ? __('no limit') : __('of :count keys', ['count' => Format::number($limit)]) }}</x-stat>
        <x-stat :label="__('Open accounts')" :value="$openAccounts">{{ __('of :count accounts', ['count' => $accounts->count()]) }}</x-stat>
        <x-stat :label="__('Customers')" :value="$customers">{{ __('registered') }}</x-stat>
    </div>

    <div class="grid gap-5 lg:grid-cols-2">
        <form method="POST" action="{{ route('superadmin.dealers.tier', $dealer) }}" class="card flex flex-col gap-4" data-once>
            @csrf
            @method('PUT')
            <x-heading size="text-lg" :sub="__('Accounts that have a level open or close by it.')">{{ __('Level') }}</x-heading>
            <div class="flex flex-wrap gap-2">
                @foreach(['bronze' => __('Bronze'), 'silver' => __('Silver'), 'gold' => __('Gold')] as $tier => $text)
                    <button type="submit" name="tier" value="{{ $tier }}" aria-pressed="{{ $dealer->tier === $tier ? 'true' : 'false' }}" class="btn {{ $dealer->tier === $tier ? 'btn-primary' : '' }}">{{ $text }}</button>
                @endforeach
            </div>
        </form>

        <div class="card flex flex-col gap-4">
            <x-heading size="text-lg" :sub="__('When it is full, the dealer cannot generate new keys.')">{{ __('Key quota') }}</x-heading>
            <div class="flex flex-wrap gap-2">
                <form method="POST" action="{{ route('superadmin.dealers.limit', $dealer) }}" class="flex min-w-0 flex-[1_1_220px] gap-2" data-once>
                    @csrf
                    @method('PUT')
                    <input type="number" name="max_generate" min="0" value="{{ $limit }}" placeholder="{{ __('No limit') }}" aria-label="{{ __('Key quota') }}" class="input">
                    <button type="submit" class="btn btn-primary">{{ __('Save') }}</button>
                </form>
                @if($limit !== null)
                    @foreach([['+500', $limit + 500, 'btn-secondary'], [__('No limit'), '', '']] as [$text, $value, $style])
                        <form method="POST" action="{{ route('superadmin.dealers.limit', $dealer) }}" data-once>@csrf @method('PUT')<input type="hidden" name="max_generate" value="{{ $value }}"><button type="submit" class="btn {{ $style }}">{{ $text }}</button></form>
                    @endforeach
                @endif
            </div>
        </div>
    </div>

    <section class="flex flex-col gap-3.5">
        <div class="flex flex-wrap items-end justify-between gap-3.5">
            <x-heading :sub="__('The accounts this dealer can generate keys for.')">{{ __('Account access') }}</x-heading>
            @if($accounts->isNotEmpty())
                <form method="POST" action="{{ route('superadmin.dealers.bulk-access', $dealer) }}" class="flex flex-wrap gap-2">
                    @csrf
                    <button type="submit" name="action" value="enable_show_for_all" class="btn btn-secondary">{{ __('Open those for everyone') }}</button>
                    <button type="submit" name="action" value="enable_all" class="btn btn-secondary">{{ __('Open all') }}</button>
                    <button type="submit" name="action" value="disable_all" class="btn">{{ __('Close all') }}</button>
                </form>
            @endif
        </div>

        @if($accounts->isEmpty())
            <x-empty :title="__('No accounts yet')">{{ __('Add accounts to your own store first.') }}</x-empty>
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <caption class="sr-only">{{ __('Account access') }}</caption>
                    <thead><tr><th scope="col">{{ __('Game') }}</th><th scope="col">{{ __('Keys used') }}</th><th scope="col">{{ __('Key limit') }}</th><th scope="col">{{ __('Lowest level') }}</th><th scope="col" class="end">{{ __('Access') }}</th></tr></thead>
                    <tbody>
                        @foreach($accounts as $account)
                            @php $access = $accessMap->get($account->id); @endphp
                            <tr>
                                <th scope="row"><x-game :account="$account" :sub="$account->username" /></th>
                                <td>{{ Format::number($keyCountMap[$account->id] ?? 0) }}</td>
                                <td>
                                    <form method="POST" action="{{ route('superadmin.dealers.account-limit', [$dealer, $account]) }}" class="flex gap-2" data-once>
                                        @csrf
                                        @method('PUT')
                                        <input type="number" name="max_keys" min="1" value="{{ $access?->max_keys }}" placeholder="{{ __('No limit') }}" aria-label="{{ __('Key limit for :name', ['name' => $account->title]) }}" class="input input-sm !w-28">
                                        <button type="submit" class="icon-btn" aria-label="{{ __('Save') }}" title="{{ __('Save') }}"><x-icon name="check" /></button>
                                    </form>
                                </td>
                                <td>
                                    <form method="POST" action="{{ route('superadmin.dealers.account-tier', [$dealer, $account]) }}">
                                        @csrf
                                        @method('PUT')
                                        <select name="min_tier" data-autosubmit aria-label="{{ __('Lowest level for :name', ['name' => $account->title]) }}" class="input input-sm !w-auto">@foreach($tiers as $tier => $text)<option value="{{ $tier }}" @selected($tier === (string) $account->min_tier)>{{ $text }}</option>@endforeach</select>
                                    </form>
                                </td>
                                <td class="end"><x-toggle :action="route('superadmin.dealers.account-toggle', [$dealer, $account])" :on="(bool) $access?->enabled" :label="__('Access to :name', ['name' => $account->title])" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
