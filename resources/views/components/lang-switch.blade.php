{{-- Dil menüsü. up: menü yukarı açılır (panelin altındaki yeri için) --}}
@props(['up' => false])

@php $languages = app(\App\Services\LanguageService::class)->active(); @endphp

@if($languages->count() > 1)
    <details class="relative" data-popover>
        <summary aria-label="{{ __('Language') }}" class="inline-flex min-h-11 list-none items-center gap-2 rounded-lg border border-line px-3 text-[14.5px] font-[650] hover:border-dash [&::-webkit-details-marker]:hidden">
            <x-icon name="globe" />
            <span @class(['hidden sm:inline' => ! $up])>{{ $languages->get(app()->getLocale())?->name ?? strtoupper(app()->getLocale()) }}</span>
        </summary>
        <ul @class(['absolute z-30 flex max-h-[min(420px,70vh)] w-[200px] flex-col gap-0.5 overflow-y-auto rounded-[10px] border border-line bg-surface p-1.5 shadow-2xl [scrollbar-width:thin]', 'bottom-full start-0 mb-2' => $up, 'top-full end-0 mt-2' => ! $up])>
            @foreach($languages as $code => $language)
                <li><a href="{{ route('switch.lang', $code) }}" lang="{{ str_replace('_', '-', $code) }}" dir="auto" class="nav-link" @if(app()->getLocale() === $code) aria-current="page" @endif>{{ $language->name }}</a></li>
            @endforeach
        </ul>
    </details>
@endif
