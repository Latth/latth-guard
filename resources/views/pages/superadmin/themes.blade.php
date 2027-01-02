@extends('layouts.panel')

@section('title', __('Themes'))
@section('subtitle', __('Choose how the pages your customers see look. The panel stays the same.'))

@section('actions')
    <a href="{{ route('customer.store-landing', Auth::user()->slug) }}" class="btn"><x-icon name="store" />{{ __('My store page') }}</a>
@endsection

@section('content')
    <div class="theme-cards">
        @foreach($themes as $theme)
            <x-theme-card :theme="$theme" :on="$theme === $site">
                <a href="{{ route('superadmin.themes', ['settings' => $theme->value]) }}#settings" class="icon-btn" aria-label="{{ __(':name settings', ['name' => $theme->label()]) }}" title="{{ __(':name settings', ['name' => $theme->label()]) }}"><x-icon name="sliders" /></a>
                <form method="POST" action="{{ route('store.theme-preview', $theme) }}" data-once>
                    @csrf
                    <button type="submit" class="btn btn-secondary" aria-label="{{ __('Preview :name', ['name' => $theme->label()]) }}">{{ __('Preview') }}</button>
                </form>
                @if($theme !== $site)
                    <form method="POST" action="{{ route('superadmin.themes.use', $theme) }}" data-once>
                        @csrf
                        @method('PUT')
                        <button type="submit" class="btn btn-primary" aria-label="{{ __('Use :name', ['name' => $theme->label()]) }}">{{ __('Use') }}</button>
                    </form>
                @endif
            </x-theme-card>
        @endforeach
    </div>

    <div class="mt-8 max-w-[1000px]">
        <section class="form-section" id="settings">
            <x-heading :sub="__('Every theme keeps its own settings.')">{{ __(':name settings', ['name' => $editing->label()]) }}</x-heading>
            <div class="flex min-w-0 flex-col gap-6">
                <form method="POST" action="{{ route('superadmin.themes.options', $editing) }}" class="flex flex-col gap-2.5" role="group" aria-labelledby="accent-label">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="motion" value="{{ (int) $options['motion'] }}">
                    <strong id="accent-label" class="font-[650]">{{ __('Accent colour') }}</strong>
                    <span class="flex flex-wrap gap-2.5">
                        @foreach(array_keys($editing->accents()) as $accent)
                            <button type="submit" name="accent" value="{{ $accent }}" class="swatch" style="background: {{ $accent }}" aria-pressed="{{ $accent === $options['accent'] ? 'true' : 'false' }}"
                                aria-label="{{ $loop->first ? __('Own colour of the theme') : __('Colour :number', ['number' => $loop->iteration]) }}"></button>
                        @endforeach
                    </span>
                </form>

                @if($editing->moves())
                    <div class="flex items-center justify-between gap-5">
                        <x-heading size="!font-sans !text-base !font-[650] !tracking-normal" :sub="__('When this is off, nothing on the page moves by itself.')">{{ __('Moving pictures') }}</x-heading>
                        <x-toggle :action="route('superadmin.themes.options', $editing)" method="PUT" :on="$options['motion']" :label="__('Moving pictures')">
                            <input type="hidden" name="accent" value="{{ $options['accent'] }}">
                            <input type="hidden" name="motion" value="{{ (int) ! $options['motion'] }}">
                        </x-toggle>
                    </div>
                @endif
            </div>
        </section>

        <section class="form-section">
            <x-heading :sub="__('Store owners choose the theme in their own settings.')">{{ __('Stores') }}</x-heading>
            <div class="flex items-center justify-between gap-5">
                <x-heading size="!font-sans !text-base !font-[650] !tracking-normal" :sub="__('When this is off, every store uses the theme chosen above.')">{{ __('Stores can choose their own theme') }}</x-heading>
                <x-toggle :action="route('superadmin.themes.stores')" method="PUT" :on="$storesChoose" :label="__('Stores can choose their own theme')" />
            </div>
        </section>
    </div>
@endsection
