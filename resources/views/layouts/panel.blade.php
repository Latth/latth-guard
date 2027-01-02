{{-- Mağaza ve süper yönetici paneli. Bölümler: title, subtitle, actions, content --}}
@extends('layouts.base')

@section('body')
    @php
        $store = auth()->user();
        $menu = [
            ['store.dashboard', 'home', __('Dashboard'), ['store.dashboard']],
            ['store.codes', 'key', __('Keys'), ['store.codes*', 'store.create-codes']],
            ['store.accounts', 'pad', __('Accounts'), ['store.accounts', 'store.accounts.edit', 'store.add-account', 'store.mailboxes*']],
            ['store.accounts.reports', 'flag', __('Reports'), ['store.accounts.reports']],
            ['store.events', 'mega', __('Events'), ['store.events']],
            ['store.reviews', 'star', __('Reviews'), ['store.reviews']],
            ['store.api-keys', 'code', 'API', ['store.api-keys']],
            ['store.settings', 'sliders', __('Settings'), ['store.settings']],
        ];
        $adminMenu = [
            ['superadmin.dashboard', 'chart', __('Overview'), ['superadmin.dashboard']],
            ['superadmin.stores', 'store', __('Stores'), ['superadmin.stores*']],
            ['superadmin.dealers', 'users', __('Dealers'), ['superadmin.dealers*']],
            ['superadmin.notifications', 'bell', __('Notices'), ['superadmin.notifications']],
            ['superadmin.platforms', 'layers', __('Platforms'), ['superadmin.platforms']],
            ['superadmin.languages', 'globe', __('Languages'), ['superadmin.languages*']],
            ['superadmin.themes', 'palette', __('Themes'), ['superadmin.themes*']],
        ];
    @endphp

    <div class="lg:flex">
        <aside class="border-b border-line bg-surface px-3.5 py-2.5 lg:sticky lg:top-0 lg:flex lg:h-svh lg:w-[232px] lg:shrink-0 lg:flex-col lg:gap-4 lg:overflow-y-auto lg:[scrollbar-width:thin] lg:border-e lg:border-b-0 lg:py-4">
            <div class="flex items-center justify-between px-1.5">
                <x-brand :href="route('store.dashboard')" />
                <button type="button" data-menu-toggle aria-controls="side-menu" aria-expanded="false" class="btn min-h-11 lg:hidden">{{ __('Menu') }}</button>
            </div>

            <div id="side-menu" class="hidden flex-1 flex-col gap-4 pt-3 lg:flex lg:pt-0 [&.is-open]:flex">
                <nav aria-label="{{ __('Main menu') }}" class="flex flex-col gap-[3px]">
                    @foreach($menu as [$route, $icon, $text, $patterns])
                        <a href="{{ route($route) }}" class="nav-link" @if(request()->routeIs(...$patterns)) aria-current="page" @endif>
                            <x-icon :name="$icon" />{{ $text }}
                            @if($route === 'store.accounts.reports' && $openReports > 0)
                                <span class="ms-auto min-w-[22px] rounded-[5px] bg-coral-dim px-1.5 py-0.5 text-center text-[12.5px] font-bold text-coral">{{ $openReports }}</span>
                            @endif
                        </a>
                    @endforeach
                    @if($store->superadmin)
                        <span class="px-3 pt-4 pb-1.5 text-[13px] font-semibold text-muted">{{ __('Super admin') }}</span>
                        @foreach($adminMenu as [$route, $icon, $text, $patterns])
                            <a href="{{ route($route) }}" class="nav-link" @if(request()->routeIs(...$patterns)) aria-current="page" @endif><x-icon :name="$icon" />{{ $text }}</a>
                        @endforeach
                    @endif
                </nav>

                <div class="mt-auto flex flex-col gap-3 border-t border-line px-1.5 pt-3.5 pb-1">
                    <div class="flex items-center gap-2.5">
                        <x-store-avatar :store="$store" class="!size-[38px]" />
                        <span class="flex min-w-0 flex-col leading-snug">
                            <span class="truncate text-[15px] font-[650]">{{ $store->store_name }}</span>
                            <form method="POST" action="{{ route('store.logout') }}">@csrf<button type="submit" class="link text-[13.5px]">{{ __('Log out') }}</button></form>
                        </span>
                    </div>
                    <x-lang-switch up />
                </div>
            </div>
        </aside>

        <main class="flex min-w-0 flex-1 flex-col gap-6 px-4 pt-6 pb-10 md:px-9 md:pt-8 md:pb-14">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div class="flex min-w-0 max-w-[640px] flex-col gap-1.5">
                    <h1 class="display text-[30px] !leading-[1.15]">@yield('title')</h1>
                    @hasSection('subtitle')<p class="text-muted text-pretty">@yield('subtitle')</p>@endif
                </div>
                <div class="flex flex-wrap items-center gap-2.5">@yield('actions')</div>
            </div>
            @include('includes.flash')
            @yield('content')
        </main>
    </div>
@endsection
