<ol class="grid gap-5 md:grid-cols-3">
    @foreach($steps as [$title, $text])
        <li class="showcase-step">
            <div @class(['box-sun' => $loop->iteration === 1, 'box-sky' => $loop->iteration === 2, 'box-leaf' => $loop->iteration === 3]) aria-hidden="true">
                @if($loop->first)
                    <span class="showcase-step-item flex -rotate-4 items-center gap-3 rounded-full bg-white py-4 ps-4 pe-[22px] text-[17px] font-bold"><span class="size-[18px] rounded-full border-4 border-brass"></span>XXXX-9C41F07A</span>
                @elseif($loop->last)
                    <span class="showcase-step-item -rotate-3 rounded-[26px] bg-[#191536] px-[26px] py-3.5 text-[44px] leading-none font-extrabold tracking-wider text-[#ffd23f]">K7R4X</span>
                @else
                    <span class="showcase-step-item flex w-[236px] rotate-3 flex-col gap-2 rounded-[22px] bg-white px-5 py-[18px] text-[14.5px]">
                        <span class="flex justify-between gap-3">{{ __('Username') }}<strong>player01</strong></span>
                        <span class="flex justify-between gap-3">{{ __('Password') }}<strong>••••••••••</strong></span>
                    </span>
                @endif
            </div>
            <div class="px-3.5">
                <h3 class="display text-[23px]">{{ $loop->iteration }}. {{ $title }}</h3>
                <p class="mt-1 text-muted">{{ $text }}</p>
            </div>
        </li>
    @endforeach
</ol>
