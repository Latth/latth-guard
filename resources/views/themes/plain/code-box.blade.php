<section class="split-card" x-data="codeBox({{ Js::from($options) }})">
    <div class="split-body">
        <div x-show="!code" class="flex flex-col items-start gap-4">
            <h2 class="display text-[clamp(24px,3vw,30px)]">{{ $question }}</h2>
            <p class="max-w-[520px] text-muted">{{ $help }}</p>
            @include('includes.get-code-button')
        </div>
        <div x-show="code" x-cloak class="flex flex-col items-start gap-2.5">
            <h2 class="font-[650] text-muted">{{ $codeTitle }}</h2>
            <output class="font-mono text-[clamp(46px,8vw,88px)] leading-none font-bold tracking-wide text-highlight" x-text="code"></output>
            <div class="mt-2 flex flex-wrap items-center gap-3">@include('includes.code-buttons')</div>
        </div>
        <p x-show="error" x-cloak x-text="error" role="alert" class="mt-4 font-[680] text-coral"></p>
    </div>
    <div class="split-side" @unless($limited) x-show="remaining > 0" x-cloak @endunless>
        <div>
            <div class="display text-lg">{{ __('Next code') }}</div>
            <div class="mt-2 font-mono text-[26px] font-semibold tracking-tighter" x-text="remaining > 0 ? timer : @js(__('Ready'))"></div>
        </div>
        @if($licenseKey->max_codes)
            <p class="text-[15px]">{{ __('Codes left') }}: <strong class="font-mono" x-text="left"></strong></p>
        @endif
        <p class="text-[14.5px] leading-snug text-muted">{{ $nextHelp }}</p>
    </div>
</section>
