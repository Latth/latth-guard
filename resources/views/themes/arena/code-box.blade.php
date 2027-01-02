<section class="arena-code" x-data="codeBox({{ Js::from($options) }})">
    <div class="flex min-w-0 flex-[999_1_560px] flex-col justify-center gap-5 max-sm:basis-full">
        <div x-show="!code" class="flex flex-col items-start gap-5">
            <h2 class="display section-title">{{ $question }}</h2>
            <p class="max-w-[600px] text-xl leading-[1.45] text-pretty">{{ $help }}</p>
            @include('includes.get-code-button')
        </div>
        <div x-show="code" x-cloak class="flex flex-col items-start gap-6">
            <h2 class="display section-title !text-[46px]">{{ $codeTitle }}</h2>
            <output class="arena-tiles" :aria-label="code"><template x-for="(character, index) in [...code]" :key="index"><span aria-hidden="true" x-text="character"></span></template></output>
            <div class="flex flex-wrap gap-1">@include('includes.code-buttons')</div>
        </div>
        <p x-show="error" x-cloak x-text="error" role="alert" class="text-lg font-bold text-coral"></p>
    </div>
    <div class="flex flex-[1_1_280px] flex-col justify-end gap-2.5" @unless($limited) x-show="remaining > 0" x-cloak @endunless>
        <strong class="text-xl font-bold">{{ __('Next code') }}</strong>
        <span class="arena-timer" x-text="remaining > 0 ? timer : @js(__('Ready'))"></span>
        @if($licenseKey->max_codes)
            <p>{{ __('Codes left') }}: <strong x-text="left"></strong></p>
        @endif
        <p class="max-w-[320px] text-muted">{{ $nextHelp }}</p>
    </div>
</section>
