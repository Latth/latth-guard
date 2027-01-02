@extends('layouts.panel')

@section('title', __('Settings'))
@section('subtitle', __('What customers see of your store.'))

@section('actions')
    <a href="{{ route('customer.store-landing', $store->slug) }}" class="btn"><x-icon name="store" />{{ __('My store page') }}</a>
@endsection

@section('content')
    <form method="POST" action="{{ route('store.settings.update') }}" enctype="multipart/form-data" class="max-w-[760px]" data-once>
        @csrf
        @method('PUT')

        <section class="form-section">
            <x-heading size="text-[19px]" :sub="__('Shown at the top of your store page.')">{{ __('Name and logo') }}</x-heading>
            <div class="flex min-w-0 flex-col gap-[18px]">
                <x-field :label="__('Store name')" name="store_name" :value="$store->store_name" required maxlength="100" />
                <div class="flex flex-col gap-2">
                    <span class="label" id="logo-label">{{ __('Logo') }}</span>
                    <div class="flex flex-wrap items-center gap-4">
                        <span id="logo-preview"><x-store-avatar :store="$store" class="!size-[72px] !text-3xl" /></span>
                        <label class="btn btn-secondary relative min-h-12 has-[input:focus-visible]:outline-2 has-[input:focus-visible]:outline-offset-2 has-[input:focus-visible]:outline-brass">
                            <x-icon name="file" />{{ __('Choose a picture') }}
                            <input type="file" name="logo" accept="image/png,image/jpeg,image/webp" class="sr-only" data-preview="#logo-preview .avatar" aria-labelledby="logo-label" aria-describedby="logo-hint">
                        </label>
                        @if($store->logo)
                            <x-check name="remove_logo">{{ __('Remove the logo') }}</x-check>
                        @endif
                    </div>
                    <p id="logo-hint" class="hint {{ $errors->has('logo') ? '!text-coral' : '' }}">{{ $errors->first('logo') ?: __('PNG, JPG or WebP, at most 512 KB. A square picture looks best. Without one, the first letter of your name is shown.') }}</p>
                </div>
            </div>
        </section>

        <section class="form-section">
            <x-heading size="text-[19px]" :sub="__('The link you give to your customers.')">{{ __('Page address') }}</x-heading>
            <div class="flex min-w-0 flex-col gap-2.5">
                <x-field :label="__('Page address')" name="slug" :value="$store->slug" mono required maxlength="100" autocomplete="off" autocapitalize="none" spellcheck="false" :hint="__('Letters, numbers and hyphens. Links to the old address stop working when you change it.')" />
                <div class="flex flex-wrap items-center gap-2.5">
                    <span class="min-w-0 font-mono text-sm text-muted [overflow-wrap:anywhere]">{{ route('customer.store-landing', $store->slug) }}</span>
                    <x-copy-button :value="route('customer.store-landing', $store->slug)" :label="__('Copy the address')" />
                </div>
                @if($store->custom_domain)
                    <p class="hint">{{ __('Your page also opens at :domain.', ['domain' => $store->custom_domain]) }}</p>
                @endif
            </div>
        </section>

        <section class="form-section">
            <x-heading size="text-[19px]" :sub="__('Shown on your store page and next to the login code. Leave empty what you do not use.')">{{ __('Contact') }}</x-heading>
            <div class="grid min-w-0 gap-4 sm:grid-cols-2">
                <x-field label="WhatsApp" name="contact_whatsapp" type="tel" :value="$store->contact_whatsapp ? '+'.$store->contact_whatsapp : null" maxlength="30" placeholder="+90 555 123 45 67" />
                <x-field label="Discord" name="contact_discord" :value="$store->contact_discord" maxlength="255" autocapitalize="none" placeholder="https://discord.gg/abc123" />
                <x-field :label="__('Email')" name="contact_email" type="email" :value="$store->contact_email" maxlength="255" />
                <x-field :label="__('Website')" name="contact_website" :value="$store->contact_website" maxlength="255" autocapitalize="none" placeholder="https://example.com" />
                <p class="hint sm:col-span-2">{{ __('You log in with :email. Customers do not see it.', ['email' => $store->admin_email]) }}</p>
            </div>
        </section>

        @if($themes->storesChoose())
            <section class="form-section">
                <x-heading size="text-[19px]" :sub="__('How your store page and the pages of your keys look.')">{{ __('Theme') }}</x-heading>
                <div class="flex min-w-0 flex-col gap-2.5" role="radiogroup" aria-label="{{ __('Theme') }}">
                    <label class="choice">
                        <input type="radio" name="theme" value="" @checked(! old('theme', $store->theme))>
                        <span>{{ __('Same as the site') }}<span class="block text-sm font-normal text-muted">{{ $themes->site()->label() }}</span></span>
                    </label>
                    @foreach(App\Enums\Theme::cases() as $theme)
                        <div class="flex items-center gap-2.5">
                            <label class="choice min-w-0 flex-1">
                                <input type="radio" name="theme" value="{{ $theme->value }}" @checked(old('theme', $store->theme) === $theme->value)>
                                <img src="{{ $theme->preview() }}" alt="" width="108" height="60" loading="lazy" class="h-auto w-[108px] shrink-0 rounded-sm">
                                <span class="min-w-0">{{ $theme->label() }}<span class="block text-sm font-normal text-muted max-sm:hidden">{{ $theme->description() }}</span></span>
                            </label>
                            <button type="submit" form="preview-{{ $theme->value }}" class="btn btn-secondary" aria-label="{{ __('Preview :name', ['name' => $theme->label()]) }}">{{ __('Preview') }}</button>
                        </div>
                    @endforeach
                    @error('theme')<p class="hint !text-coral" role="alert">{{ $message }}</p>@enderror
                </div>
            </section>
        @endif

        <div class="border-t border-line pt-6">
            <button type="submit" class="btn btn-primary btn-lg">{{ __('Save') }}</button>
        </div>
    </form>

    {{-- Önizleme düğmeleri ayrı formlardır; ayar formu kaydedilmez --}}
    @if($themes->storesChoose())
        @foreach(App\Enums\Theme::cases() as $theme)
            <form method="POST" action="{{ route('store.theme-preview', $theme) }}" id="preview-{{ $theme->value }}" hidden>@csrf</form>
        @endforeach
    @endif
@endsection
