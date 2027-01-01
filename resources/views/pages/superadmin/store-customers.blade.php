@extends('layouts.panel')

@section('title', __('Customers of :store', ['store' => $store->store_name]))
@section('subtitle', trans_choice(':count customer account.|:count customer accounts.', $customers->total()))

@section('actions')
    <x-back-link :href="route('superadmin.stores')">{{ __('Stores') }}</x-back-link>
@endsection

@section('content')
    @if($customers->total() > 0 || request('search'))
        <x-search :label="__('Search customers')" :placeholder="__('Username or key')" />
    @endif

    @forelse($customers as $customer)
        <section class="mt-2 flex flex-col gap-3.5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <span class="avatar !size-[38px]" aria-hidden="true">{{ mb_strtoupper(mb_substr($customer->username, 0, 1)) }}</span>
                    <div><h2 class="text-lg font-bold">{{ $customer->username }}</h2><span class="text-[14.5px] text-muted">{{ trans_choice(':count key|:count keys', $customer->licenseKeys->count()) }}</span></div>
                </div>
                <form method="POST" action="{{ route('superadmin.stores.customers.reward', [$store, $customer]) }}" class="flex flex-wrap gap-2" data-once>
                    @csrf
                    <input type="text" name="prefix" value="REWARD" maxlength="20" pattern="[A-Za-z0-9_\-]+" aria-label="{{ __('Prefix of the gift key for :name', ['name' => $customer->username]) }}" class="input input-sm !w-32 font-mono">
                    <button type="submit" class="btn btn-secondary"><x-icon name="gift" />{{ __('Give a gift key') }}</button>
                </form>
            </div>
            <div class="table-wrap">
                <table class="data-table">
                    <caption class="sr-only">{{ __('Keys of :name', ['name' => $customer->username]) }}</caption>
                    <thead><tr><th scope="col">{{ __('Key') }}</th><th scope="col">{{ __('Game') }}</th><th scope="col">{{ __('First used') }}</th><th scope="col">{{ __('Status') }}</th></tr></thead>
                    <tbody>
                        @foreach($customer->licenseKeys as $key)
                            @php $slot = $key->slots->first(); $more = $key->slots->count() - 1; @endphp
                            <tr>
                                <th scope="row"><x-key-text :value="$key->use_key" /></th>
                                <td class="wide">@if($slot)<x-game :account="$slot->account" :title="$slot->used_game" :sub="$more > 0 ? trans_choice('and :count more game|and :count more games', $more) : null" />@else<span class="text-muted">{{ __('The customer picks') }}</span>@endif</td>
                                <td class="text-[14.5px] text-muted">{{ \App\Utils\Format::date($key->first_use) ?: __('None yet') }}</td>
                                <td><span class="flex flex-wrap gap-2"><x-key-status :key="$key" />@if($key->is_reward)<x-chip tone="yellow" icon="gift">{{ __('Gift') }}</x-chip>@endif</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @empty
        <x-empty :title="request('search') ? __('No customers found') : __('No customers yet')">{{ __('Customers who create an account and add a key of this store are listed here.') }}</x-empty>
    @endforelse
    {{ $customers->links() }}
@endsection
