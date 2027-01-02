{{-- Üç adım; her birinin arkasında bir oyunun görseli var --}}
<ol class="grid gap-x-5 gap-y-9 md:grid-cols-3">
    @foreach($steps as [$title, $text])
        <li class="flex flex-col gap-5">
            <div class="stage-step" aria-hidden="true">
                @if($slides->isNotEmpty())<x-art :account="$slides[$loop->iteration % $slides->count()]" />@endif
                @if($loop->first)
                    <div class="stage-step-item flex items-center gap-3 font-mono text-[15px] font-semibold tracking-tight"><x-icon name="key" size="20" class="text-highlight" />XXXX-9C41F07A</div>
                @elseif($loop->last)
                    <div class="stage-step-item font-mono text-4xl leading-none font-bold tracking-wider text-highlight">K7R4X</div>
                @else
                    <div class="stage-step-item flex w-[250px] flex-col gap-2.5 text-sm">
                        <span class="flex justify-between gap-3"><span class="text-muted">{{ __('Username') }}</span><strong class="font-semibold">player01</strong></span>
                        <span class="h-px bg-line"></span>
                        <span class="flex justify-between gap-3"><span class="text-muted">{{ __('Password') }}</span><strong class="font-semibold">••••••••••</strong></span>
                    </div>
                @endif
            </div>
            <div>
                <h3 class="display text-xl">{{ $loop->iteration }}. {{ $title }}</h3>
                <p class="mt-1 text-muted">{{ $text }}</p>
            </div>
        </li>
    @endforeach
</ol>
