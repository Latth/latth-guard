<section class="stage-code" x-data="codeBox({{ Js::from($options) }})">
    <div class="stage-code-main">
        <div x-show="!code" class="flex flex-col items-center gap-5">
            <h2 class="display section-title">{{ $question }}</h2>
            <p class="max-w-[540px] text-[17px] text-[#d5dcea] text-pretty">{{ $help }}</p>
            @include('includes.get-code-button')
        </div>
        <div x-show="code" x-cloak class="flex max-w-full flex-col items-center gap-6">
            <h2 class="text-[19px] font-semibold text-[#d5dcea]">{{ $codeTitle }}</h2>
            <output class="stage-code-value" x-text="code"></output>
            <div class="flex flex-wrap justify-center gap-2.5">@include('includes.code-buttons')</div>
        </div>
        <p x-show="error" x-cloak x-text="error" role="alert" class="font-[650] text-coral"></p>
    </div>
    <div class="stage-code-next" @unless($limited) x-show="remaining > 0" x-cloak @endunless>
        <span class="flex flex-wrap items-baseline gap-x-3.5">
            <strong class="font-[650]">{{ __('Next code') }}</strong>
            <span class="font-mono text-xl font-semibold tracking-tighter" x-text="remaining > 0 ? timer : @js(__('Ready'))"></span>
            @if($licenseKey->max_codes)
                <span class="text-muted">{{ __('Codes left') }}: <strong class="font-mono text-fg" x-text="left"></strong></span>
            @endif
        </span>
        <span class="text-[15px] text-muted">{{ $nextHelp }}</span>
    </div>
</section>
