@extends('layouts.panel')

@section('title', __('Overview'))
@section('subtitle', __('All stores of this installation together.'))

@section('actions')
    <a href="{{ route('superadmin.notifications') }}" class="btn btn-primary"><x-icon name="bell" />{{ __('Write a notice') }}</a>
@endsection

@section('content')
    <div class="stats">
        <x-stat :label="__('Stores')" :value="$totalStores">{{ trans_choice(':count is a dealer|:count are dealers', $totalDealers) }}</x-stat>
        <x-stat :label="__('Accounts')" :value="$totalAccounts">{{ __('in all stores') }}</x-stat>
        <x-stat :label="__('Keys')" :value="$totalKeys">{{ __(':percent% used', ['percent' => $usedPercent]) }}</x-stat>
        <x-stat :label="__('Codes requested today')" :value="$codesToday">{{ __('in all stores') }}</x-stat>
    </div>

    <div class="split">
        <div class="flex flex-col gap-3.5">
            <x-heading>{{ __('Waiting applications') }}</x-heading>
            @forelse($applications as $application)
                <x-application :application="$application" />
            @empty
                <p class="text-muted">{{ __('No application is waiting.') }}</p>
            @endforelse

            <x-heading class="mt-4">{{ __('Live notices') }}</x-heading>
            @forelse($notifications as $notice)
                <div class="card flex items-start gap-3.5">
                    <x-icon name="bell" size="21" class="mt-0.5 text-ice" />
                    <div class="min-w-0 flex-1"><strong class="text-[17px]">{{ $notice->title }}</strong><p class="mt-1 whitespace-pre-line text-muted">{{ $notice->content }}</p></div>
                    <a href="{{ route('superadmin.notifications', ['edit' => $notice->id]) }}" class="icon-btn" aria-label="{{ __('Edit :name', ['name' => $notice->title]) }}" title="{{ __('Edit') }}"><x-icon name="edit" /></a>
                </div>
            @empty
                <p class="text-muted">{{ __('There is no live notice.') }}</p>
            @endforelse
        </div>

        <nav aria-label="{{ __('Shortcuts') }}" class="flex flex-col gap-3.5">
            <x-heading>{{ __('Shortcuts') }}</x-heading>
            @foreach([['superadmin.stores', 'store', __('Stores')], ['superadmin.dealers', 'users', __('Dealers')], ['superadmin.notifications', 'bell', __('Notices')], ['superadmin.platforms', 'layers', __('Platforms')]] as [$route, $icon, $text])
                <a href="{{ route($route) }}" class="card flex min-h-[66px] items-center gap-3.5 !py-0 text-[16.5px] font-[650] hover:bg-surface-2"><x-icon :name="$icon" size="21" class="text-brass" />{{ $text }}<x-icon name="arrow" size="17" class="ml-auto text-muted" /></a>
            @endforeach
        </nav>
    </div>
@endsection
