@extends('layouts.customer')

@section('title', __('My games'))

@section('content')
    <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
        <h1 class="page-title">{{ __('Your games') }}</h1>
        <div class="flex flex-wrap gap-3">
            @if($allKeys->isNotEmpty())
                <a href="{{ route('home') }}" class="btn btn-primary"><x-icon name="plus" />{{ __('Add a key') }}</a>
            @endif
            <form method="POST" action="{{ route('customer.logout') }}">@csrf<button type="submit" class="btn"><x-icon name="out" />{{ __('Log out') }}</button></form>
        </div>
    </div>

    @forelse($stores as $store)
        @php $reward = $rewards[$store->id] ?? null; @endphp
        <section class="mb-12">
            <div class="mb-4 flex items-center gap-3.5">
                <x-store-avatar :store="$store" class="!size-12" />
                <div>
                    <h2 class="display text-[21px]"><a href="{{ route('customer.store-landing', $store->slug) }}">{{ $store->store_name }}</a></h2>
                    <span class="text-[15px] text-muted">{{ trans_choice(':count game bought|:count games bought', $gameCounts[$store->id]) }}</span>
                </div>
            </div>

            @if($reward)
                <div class="split-card mb-4">
                    <div class="split-body flex flex-col gap-3.5">
                        <div class="display text-2xl">{{ $reward['eligible'] ? __('Your free game is ready') : trans_choice(':count more game and the next one is free|:count more games and the next one is free', $reward['remaining']) }}</div>
                        @php $done = $reward['eligible'] ? $reward['threshold'] : $reward['progress_into']; @endphp
                        <div role="img" aria-label="{{ __(':done of :total games', ['done' => $done, 'total' => $reward['threshold']]) }}" class="flex gap-2">
                            @for($i = 0; $i < min($reward['threshold'], 20); $i++)
                                <span class="h-[18px] flex-1 rounded border {{ $i < $done ? 'border-brass bg-brass' : 'border-dash' }}"></span>
                            @endfor
                        </div>
                        <div class="text-[15px] text-muted">{{ __('1 free game for every :count games you buy.', ['count' => $reward['threshold']]) }}</div>
                    </div>
                    @if($reward['eligible'])
                        <div class="split-side">
                            <div class="text-[15px] font-semibold">{{ trans_choice('You have :count unclaimed gift.|You have :count unclaimed gifts.', $reward['unclaimed']) }}</div>
                            <form method="POST" action="{{ route('customer.claim-reward', $store) }}" data-once>@csrf<button type="submit" class="btn btn-primary w-full"><x-icon name="gift" />{{ __('Get the gift') }}</button></form>
                        </div>
                    @endif
                </div>
            @endif

            @foreach($allKeys->where('store_id', $store->id) as $key)
                <article class="grid gap-6 border-t border-line py-6 lg:grid-cols-[minmax(250px,1fr)_2fr]">
                    <div class="flex flex-col items-start gap-2.5">
                        <div class="flex flex-wrap gap-2">
                            <x-key-status :key="$key" />
                            @if($key->is_reward)<x-chip tone="yellow" icon="gift">{{ __('Gift') }}</x-chip>@endif
                        </div>
                        <x-key-text :value="$key->use_key" class="!text-[13.5px]" />
                        <p class="text-[14.5px] text-muted">
                            @if($key->first_use){{ __('First used') }}: {{ \App\Utils\Format::date($key->first_use) }}<br>@endif
                            @if($key->expiresAt())
                                {{ __('Ends') }}: {{ \App\Utils\Format::date($key->expiresAt()) }}
                            @elseif($key->end_date)
                                {{ trans_choice(':count day from first use|:count days from first use', $key->end_date) }}
                            @else
                                {{ __('No end date') }}
                            @endif
                        </p>
                    </div>

                    @if($key->isUsable())
                        <div class="grid grid-cols-[repeat(auto-fill,minmax(108px,138px))] gap-4">
                            @foreach($key->slots->whereNotNull('account') as $slot)
                                <form method="POST" action="{{ route('customer.enter-key', $key) }}">
                                    @csrf
                                    <input type="hidden" name="slot_id" value="{{ $slot->id }}">
                                    <button type="submit" class="block w-full text-start" aria-label="{{ __('Open :game', ['game' => $slot->account->title]) }}">
                                        <x-cover :account="$slot->account" />
                                        <span class="flex min-h-10 items-center justify-between text-[14.5px] font-[650] text-highlight">{{ __('Open') }}<x-icon name="arrow" size="15" /></span>
                                    </button>
                                </form>
                            @endforeach
                            @if($key->max_accounts > $key->slots->count())
                                <form method="POST" action="{{ route('customer.enter-key', $key) }}">
                                    @csrf
                                    <button type="submit" class="flex aspect-[2/3] w-full flex-col items-center justify-center gap-2.5 rounded-lg border-2 border-dashed border-dash text-[15px] font-[650] hover:border-brass"><x-icon name="plus" size="24" class="text-highlight" />{{ __('Add a game') }}</button>
                                </form>
                            @endif
                        </div>
                    @else
                        <p class="max-w-[420px] self-center text-muted">{{ __('This key has expired. Get a new key from your seller to play again.') }}</p>
                    @endif
                </article>
            @endforeach
        </section>
    @empty
        <div class="flex flex-wrap items-center gap-[50px] rounded-box border-2 border-dashed border-dash p-6 md:p-11">
            <div aria-hidden="true" class="hidden w-[330px] gap-3 md:flex">
                @foreach(['mt-6', '', 'mt-6'] as $class)
                    <span class="{{ $class }} aspect-[2/3] flex-1 rounded-lg border-2 border-dashed border-dash"></span>
                @endforeach
            </div>
            <div class="flex-[1_1_300px]">
                <h2 class="display mb-2.5 text-3xl">{{ __('Nothing here yet') }}</h2>
                <p class="mb-5 max-w-[420px] text-[17px] text-muted">{{ __('Add your first key and keep your game and its sign-in details here.') }}</p>
                <a href="{{ route('home') }}" class="btn btn-primary"><x-icon name="plus" />{{ __('Add a key') }}</a>
            </div>
        </div>
    @endforelse
@endsection
