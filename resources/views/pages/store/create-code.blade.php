@extends('layouts.panel')

@section('title', __('Generate keys'))
@section('subtitle', __('Choose the settings and check them in the preview.'))

@section('actions')
    <x-back-link :href="route('store.codes')">{{ __('Keys') }}</x-back-link>
@endsection

@section('content')
    @php
        $options = [
            'quantity' => (int) old('quantity', 1),
            'slots' => (int) old('max_accounts', 1),
            'days' => (string) old('duration_days', '30'),
            'prefix' => old('prefix') ?? '',
            'account' => (string) old('account_id', ''),
        ];
        $dayOptions = ['1', '3', '7', '10', '30', '60', '90', '180', '365', ''];
    @endphp

    <form method="POST" action="{{ route('store.store-keys') }}" x-data="keyGenerator({{ Js::from($options) }})" class="grid items-start gap-10 xl:grid-cols-[1fr_340px]">
        @csrf
        <div class="min-w-0">
            <section class="form-section">
                <x-heading size="text-[19px]" :sub="__('If you choose no game, the customer picks one from your store.')">{{ __('Which game?') }}</x-heading>
                <div class="flex min-w-0 flex-col gap-4">
                    @if($accounts->count() > 7)
                        <x-search :label="__('Search accounts')" :placeholder="__('Game or username')" filter="#accounts" />
                    @endif
                    <fieldset id="accounts" class="grid max-h-[460px] grid-cols-[repeat(auto-fill,minmax(112px,1fr))] gap-2 overflow-y-auto">
                        <legend class="sr-only">{{ __('Which game?') }}</legend>
                        <label class="relative rounded-xl border-2 border-transparent p-1 has-checked:border-brass has-focus-visible:outline-3 has-focus-visible:outline-brass" data-filter-text="">
                            <input type="radio" name="account_id" value="" x-model="account" class="sr-only">
                            <span class="flex aspect-[2/3] flex-col items-center justify-center gap-2 rounded-lg border-2 border-dashed border-dash p-2 text-center text-sm font-[650]"><x-icon name="user" size="24" class="text-brass" />{{ __('The customer picks') }}</span>
                        </label>
                        @foreach($accounts as $account)
                            <label class="relative rounded-xl border-2 border-transparent p-1 has-checked:border-brass has-focus-visible:outline-3 has-focus-visible:outline-brass" data-filter-text="{{ $account->title }} {{ $account->username }}">
                                <input type="radio" name="account_id" value="{{ $account->id }}" x-model="account" class="sr-only">
                                <x-cover :account="$account" />
                                <span class="mt-1 block truncate font-mono text-[11.5px] tracking-tight text-muted">{{ $account->username }}</span>
                                <span x-show="account === '{{ $account->id }}'" x-cloak class="absolute top-2.5 end-2.5 grid size-7 place-items-center rounded-md bg-brass text-ink"><x-icon name="check" size="17" /></span>
                            </label>
                        @endforeach
                    </fieldset>
                </div>
            </section>

            <section class="form-section">
                <x-heading size="text-[19px]" :sub="__('At most 1,000 at a time.')">{{ __('How many keys?') }}</x-heading>
                <div class="flex min-w-0 flex-col gap-[18px]">
                    <div class="grid gap-4 sm:grid-cols-2">
                        @foreach([['quantity', 'quantity', __('Number of keys'), 1000], ['max_accounts', 'slots', __('Games per key'), 10]] as [$name, $field, $label, $max])
                            <div class="flex flex-col gap-2">
                                <label for="f-{{ $name }}" class="label">{{ $label }}</label>
                                <div class="flex overflow-hidden rounded-lg border border-line bg-ground">
                                    <button type="button" class="size-12 shrink-0 bg-surface-3 text-xl font-bold" aria-label="{{ __('Less') }}" @click="step('{{ $field }}', -1, {{ $max }})">−</button>
                                    <input id="f-{{ $name }}" name="{{ $name }}" type="number" min="1" max="{{ $max }}" required x-model.number="{{ $field }}" class="w-full min-w-0 [appearance:textfield] text-center font-mono text-xl font-semibold [&::-webkit-inner-spin-button]:appearance-none">
                                    <button type="button" class="size-12 shrink-0 bg-surface-3 text-xl font-bold" aria-label="{{ __('More') }}" @click="step('{{ $field }}', 1, {{ $max }})">+</button>
                                </div>
                                <span class="hint">{{ __('Between 1 and :max', ['max' => \App\Utils\Format::number($max)]) }}</span>
                            </div>
                        @endforeach
                    </div>
                    <x-field :label="__('Prefix')" name="prefix" mono maxlength="20" pattern="[A-Za-z0-9_\-]+" x-model="prefix" :placeholder="__('Optional')" :hint="__('Shown at the start of the key. Letters, numbers, - and _ only.')" />
                </div>
            </section>

            <section class="form-section">
                <x-heading size="text-[19px]" :sub="__('The time starts when the customer first uses the key.')">{{ __('How long is it valid?') }}</x-heading>
                <div class="flex min-w-0 flex-col gap-[18px]">
                    <fieldset class="flex flex-wrap gap-2">
                        <legend class="sr-only">{{ __('How long is it valid?') }}</legend>
                        @foreach($dayOptions as $days)
                            <label class="inline-flex min-h-[46px] items-center rounded-lg border border-line px-4 text-[15px] font-[650] has-checked:border-brass has-checked:bg-brass has-checked:text-ink has-focus-visible:outline-3 has-focus-visible:outline-offset-2 has-focus-visible:outline-brass"><input type="radio" name="duration_days" value="{{ $days }}" x-model="days" class="sr-only">{{ $days === '' ? __('No end date') : trans_choice(':count day|:count days', (int) $days) }}</label>
                        @endforeach
                    </fieldset>
                    <div class="grid items-start gap-4 sm:grid-cols-2">
                        <x-field :label="__('Wait between two codes')" name="refresh_get_time" value="" :options="$waitOptions" :hint="__('After getting a code, the customer waits this long for the next one.')" />
                        <x-field :label="__('Most codes per login')" name="max_codes" type="number" min="1" max="10000" :placeholder="__('No limit')" :hint="__('When they are used up, no more codes are given until you reset the key.')" />
                    </div>
                </div>
            </section>

            <section class="form-section">
                <x-heading size="text-[19px]">{{ __('List') }}</x-heading>
                <x-switch-row name="download_txt" :sub="__('The list downloads as soon as the keys are ready.')">{{ __('Download a TXT file') }}</x-switch-row>
            </section>
        </div>

        <aside class="flex min-w-0 flex-col gap-4 xl:sticky xl:top-8">
            <div class="split-card" aria-live="polite">
                <div class="split-body">
                    <div class="text-[15px] font-[650]">{{ $store->store_name }}</div>
                    <div class="my-4 font-mono text-[19px] leading-normal font-bold tracking-tight"><span x-show="prefix" x-cloak class="block break-all uppercase" x-text="prefix"></span>•••• •••• ••••<br>•••• ••</div>
                    <div class="flex gap-6 text-[14.5px] leading-snug text-muted">
                        <span>{{ __('Time') }}<br><strong class="text-lg text-fg" x-text="days ? @js(__(':count days')).replace(':count', days) : @js(__('No end date'))"></strong></span>
                        <span>{{ __('Games') }}<br><strong class="text-lg text-fg" x-text="slots"></strong></span>
                        <span>{{ __('Keys') }}<br><strong class="text-lg text-fg" x-text="quantity"></strong></span>
                    </div>
                </div>
            </div>
            <button type="submit" class="btn btn-primary min-h-14 text-[17px]">{{ __('Generate') }}</button>
            @if($store->max_generate !== null)
                <p class="text-[14.5px] text-muted">{{ __('Keys left in your quota: :count', ['count' => \App\Utils\Format::number(max(0, $store->max_generate - $store->generated_count))]) }}</p>
            @endif
        </aside>
    </form>
@endsection
