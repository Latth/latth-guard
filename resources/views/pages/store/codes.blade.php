@extends('layouts.panel')

@php use App\Utils\Format; @endphp

@section('title', __('Keys'))
@section('subtitle', __(':total keys, :unused not used yet.', ['total' => Format::number($total), 'unused' => Format::number($unused)]))

@section('actions')
    <a href="{{ route('store.create-codes') }}" class="btn btn-primary"><x-icon name="plus" />{{ __('Generate keys') }}</a>
@endsection

@section('content')
    @if($total > 0)
        <div class="flex flex-wrap items-center justify-between gap-3">
            <x-search :label="__('Search keys')" :placeholder="__('Key or game')">
                @if($status)<input type="hidden" name="status" value="{{ $status }}">@endif
            </x-search>
            @php
                $filters = ['' => __('All'), 'active' => __('Active'), 'unused' => __('Not used'), 'expired' => __('Expired'), 'disabled' => __('Disabled')];
                $tabs = collect($filters)->map(fn ($text, $value) => [$text, route('store.codes', array_filter(['status' => $value, 'search' => request('search')])), (string) $status === (string) $value]);
            @endphp
            <x-tabs :label="__('Status')" :items="$tabs" />
        </div>
    @endif

    @if($keys->isEmpty())
        <x-empty :title="$total > 0 ? __('No keys found') : __('No keys yet')">{{ $total > 0 ? __('Change the search or the filter.') : __('Generate your first keys and send them to your customers.') }}</x-empty>
    @else
        <div class="table-wrap">
            <table class="data-table">
                <caption class="sr-only">{{ __('Keys') }}</caption>
                <thead><tr><th scope="col">{{ __('Key') }}</th><th scope="col">{{ __('Game') }}</th><th scope="col">{{ __('Usage') }}</th><th scope="col">{{ __('Status') }}</th><th scope="col" class="end">{{ __('Actions') }}</th></tr></thead>
                <tbody>
                    @foreach($keys as $key)
                        @php $slot = $key->slots->first(); $more = $key->slots->count() - 1; @endphp
                        <tr>
                            <th scope="row"><x-key-text :value="$key->use_key" /></th>
                            <td class="wide">
                                @if($slot)
                                    <x-game :account="$slot->account" :title="$slot->used_game" :sub="$more > 0 ? trans_choice('and :count more game|and :count more games', $more) : $slot->account?->username" />
                                @else
                                    <span class="text-[14.5px] text-muted">{{ __('The customer picks') }}</span>
                                @endif
                            </td>
                            <td class="text-[14.5px]">
                                @if($key->first_use)
                                    {{ __('Last') }}: {{ Format::ago($key->lastUsedAt() ?? $key->first_use) }}<br><span class="text-muted">{{ __('First') }}: {{ Format::date($key->first_use) }}</span>
                                @else
                                    <span class="text-muted">{{ __('None yet') }}</span>
                                @endif
                            </td>
                            <td><x-key-status :key="$key" /></td>
                            <td class="end">
                                <span class="inline-flex gap-2">
                                    <x-copy-button :value="$key->use_key" :label="__('Copy the key')" />
                                    <a href="{{ route('store.codes.edit', $key) }}" class="icon-btn" aria-label="{{ __('Edit the key') }}" title="{{ __('Edit the key') }}"><x-icon name="edit" /></a>
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $keys->links() }}
    @endif
@endsection
