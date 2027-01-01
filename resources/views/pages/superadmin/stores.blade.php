@extends('layouts.panel')

@php use App\Utils\Format; @endphp

@section('title', __('Stores'))
@section('subtitle', __('A store you turn off cannot open the panel. Its keys still work.'))

@section('content')
    <x-search :label="__('Search stores')" :placeholder="__('Store name or email')" filter="#stores" />

    <div class="table-wrap">
        <table class="data-table">
            <caption class="sr-only">{{ __('Stores') }}</caption>
            <thead><tr><th scope="col">{{ __('Store') }}</th><th scope="col">{{ __('Own domain') }}</th><th scope="col">{{ __('Keys') }}</th><th scope="col">{{ __('Customers') }}</th><th scope="col">{{ __('Access') }}</th><th scope="col" class="end">{{ __('Delete') }}</th></tr></thead>
            <tbody id="stores">
                @foreach($stores as $store)
                    <tr data-filter-text="{{ $store->store_name }} {{ $store->admin_email }} {{ $store->slug }}">
                        <th scope="row"><x-store-line :store="$store"><br><a href="{{ route('customer.store-landing', $store->slug) }}" class="link">/{{ $store->slug }}</a></x-store-line></th>
                        <td class="wide">
                            <form method="POST" action="{{ route('superadmin.stores.update-domain', $store) }}" class="flex gap-2" data-once>
                                @csrf
                                @method('PUT')
                                <input type="text" name="custom_domain" value="{{ $store->custom_domain }}" maxlength="255" placeholder="{{ __('No domain') }}" aria-label="{{ __('Own domain of :name', ['name' => $store->store_name]) }}" class="input input-sm md:min-w-[170px]">
                                <button type="submit" class="icon-btn" aria-label="{{ __('Save') }}" title="{{ __('Save') }}"><x-icon name="check" /></button>
                            </form>
                        </td>
                        <td class="text-[15px]">{{ Format::number($store->license_keys_count) }}<br><span class="text-sm text-muted">{{ $store->max_generate === null ? __('no limit') : __('at most :count', ['count' => Format::number($store->max_generate)]) }}</span></td>
                        <td><a href="{{ route('superadmin.stores.customers', $store) }}" class="link inline-flex min-h-11 items-center font-[650]">{{ trans_choice(':count customer|:count customers', $store->customers_count) }}</a></td>
                        <td>@unless($store->superadmin)<x-toggle :action="route('superadmin.stores.toggle', $store)" :on="$store->global_access" :label="__('Panel access of :name', ['name' => $store->store_name])" />@endunless</td>
                        <td class="end">
                            @if($store->superadmin)
                                <x-chip tone="yellow" icon="lock">{{ __('Protected') }}</x-chip>
                            @else
                                <x-delete-button :action="route('superadmin.stores.delete', $store)" :label="__('Delete :name', ['name' => $store->store_name])" :confirm="__('Delete :name with all its accounts and keys? This cannot be undone.', ['name' => $store->store_name])" />
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <p id="stores-empty" hidden class="text-muted">{{ __('No stores found.') }}</p>
@endsection
