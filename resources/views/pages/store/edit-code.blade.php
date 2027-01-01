@extends('layouts.panel')

@php
    use App\Utils\Format;

    $expires = $key->expiresAt();
    $accountOptions = $accounts->mapWithKeys(fn ($account) => [$account->id => $account->title.', '.$account->username]);
    $wait = (int) $key->slots->max(fn ($slot) => $slot->longestWait());
    $taken = (int) $key->slots->max(fn ($slot) => max($slot->codesTaken('main'), $slot->codesTaken('linked')));
    $facts = [
        __('First used') => Format::date($key->first_use) ?: __('None yet'),
        __('Last used') => Format::ago($key->lastUsedAt()) ?: __('None yet'),
        __('Last IP address') => $key->last_ip ?: '-',
        __('Last code') => $key->slots->flatMap->codes->whereNotNull('code')->sortByDesc('taken_at')->first()?->code ?? '-',
    ];
@endphp

@section('title', __('Edit key'))
@section('subtitle', match (true) {
    $expires !== null => __('This key is valid until :date.', ['date' => Format::date($expires)]),
    $key->end_date !== null => trans_choice('Valid for :count day from first use.|Valid for :count days from first use.', $key->end_date),
    default => __('This key has no end date.'),
})

@section('actions')
    <x-back-link :href="route('store.codes')">{{ __('Keys') }}</x-back-link>
@endsection

@section('content')
    <div class="split-card">
        <div class="split-body">
            <div class="mb-2 text-[15px] text-muted">{{ __('Key') }}</div>
            <div class="font-mono text-[clamp(17px,2.2vw,27px)] leading-snug font-bold tracking-tight [overflow-wrap:anywhere]">{{ $key->use_key }}</div>
        </div>
        <div class="split-side">
            <x-copy-button :value="$key->use_key" class="btn-primary">{{ __('Copy') }}</x-copy-button>
            <form method="POST" action="{{ route('store.toggle-key', $key) }}" data-once>@csrf<button type="submit" class="btn w-full">{{ $key->isDisabled() ? __('Turn the key on') : __('Turn the key off') }}</button></form>
        </div>
    </div>

    <div class="grid items-start gap-6 xl:grid-cols-[1.4fr_1fr]">
        <div class="card flex min-w-0 flex-col gap-5">
            <x-heading :sub="trans_choice('{0} No game yet. The customer picks, or you add one here.|{1} :count game added.|[2,*] :count games added.', $key->slots->count())">{{ __('Games') }}</x-heading>

            @foreach($key->slots as $slot)
                <form method="POST" action="{{ route('store.update-key-game', $key) }}" class="flex flex-wrap items-end gap-3" data-once>
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="slot_id" value="{{ $slot->id }}">
                    <label class="flex min-w-0 flex-[1_1_240px] flex-col gap-2"><span class="label">{{ __('Game :number', ['number' => $loop->iteration]) }}</span>
                        <select name="account_id" class="input">
                            @if($slot->account === null)
                                <option value="" selected disabled>{{ __(':game (deleted account)', ['game' => $slot->used_game]) }}</option>
                            @elseif(! $accountOptions->has($slot->account_id))
                                <option value="{{ $slot->account_id }}" selected>{{ $slot->account->title }}</option>
                            @endif
                            @foreach($accountOptions as $id => $text)<option value="{{ $id }}" @selected($id === $slot->account_id)>{{ $text }}</option>@endforeach
                        </select>
                    </label>
                    <button type="submit" class="btn btn-secondary min-h-12">{{ __('Change') }}</button>
                </form>
            @endforeach

            @if($key->freeSlots() > 0 && $accounts->isNotEmpty())
                <form method="POST" action="{{ route('store.update-key-game', $key) }}" class="flex flex-wrap items-end gap-3" data-once>
                    @csrf
                    @method('PUT')
                    <label class="flex min-w-0 flex-[1_1_240px] flex-col gap-2"><span class="label">{{ __('Add a game') }}</span>
                        <select name="account_id" required class="input"><option value="">{{ __('Pick a game') }}</option>@foreach($accountOptions as $id => $text)<option value="{{ $id }}">{{ $text }}</option>@endforeach</select>
                    </label>
                    <button type="submit" class="btn btn-secondary min-h-12"><x-icon name="plus" />{{ __('Add') }}</button>
                </form>
            @endif

            <form method="POST" action="{{ route('store.update-key-limits', $key) }}" class="flex flex-wrap items-start gap-3 border-t border-line pt-5" data-once>
                @csrf
                @method('PUT')
                <div class="flex-[1_1_200px]"><x-field :label="__('Most games on this key')" name="max_accounts" type="number" :value="$key->max_accounts" min="{{ max(1, $key->slots->count()) }}" max="10" required :hint="__('It cannot be lower than the games already added.')" /></div>
                <div class="flex-[1_1_200px]"><x-field :label="__('Most codes per login')" name="max_codes" type="number" :value="$key->max_codes" min="1" max="10000" :placeholder="__('No limit')" :hint="$key->max_codes ? __('Used so far: :count', ['count' => $taken]) : __('Each game and each account counts on its own.')" /></div>
                <button type="submit" class="btn btn-secondary min-h-12 sm:mt-[30px]">{{ __('Save') }}</button>
            </form>

            <div class="flex flex-wrap items-center justify-between gap-3.5 border-t border-line pt-5">
                <x-heading size="text-[17px]" :sub="match (true) {
                    ! $key->refresh_get_time => __('This key has no wait between codes.'),
                    $wait > 0 => __('The customer can get a new code in :time.', ['time' => \Carbon\CarbonInterval::seconds($wait)->cascade()->forHumans(['parts' => 2])]),
                    default => __('The customer can get a code now.'),
                }">{{ __('Wait between two codes') }}</x-heading>
                @if($wait > 0 || ($key->max_codes && $taken > 0))
                    <form method="POST" action="{{ route('store.refresh-code', $key) }}" data-once>@csrf<button type="submit" class="btn btn-secondary"><x-icon name="ref" />{{ __('Reset the wait and the count') }}</button></form>
                @endif
            </div>
        </div>

        <div class="flex min-w-0 flex-col gap-6">
            <div class="card">
                <x-heading class="mb-3.5">{{ __('Usage') }}</x-heading>
                <dl>
                    <div class="flex justify-between gap-4 border-t border-line py-3"><dt class="text-muted">{{ __('Status') }}</dt><dd><x-key-status :key="$key" /></dd></div>
                    @foreach($facts as $label => $value)
                        <div class="flex justify-between gap-4 border-t border-line py-3"><dt class="text-muted">{{ $label }}</dt><dd class="text-end font-semibold">{{ $value }}</dd></div>
                    @endforeach
                </dl>
            </div>
            <div class="card flex flex-col items-start gap-4">
                <x-heading size="text-[17px]" :sub="__('The customer loses access at once. This cannot be undone.')">{{ __('Delete the key') }}</x-heading>
                <x-delete-button :action="route('store.delete-key', $key)" label="" :confirm="__('Delete this key? This cannot be undone.')">{{ __('Delete') }}</x-delete-button>
            </div>
        </div>
    </div>
@endsection
