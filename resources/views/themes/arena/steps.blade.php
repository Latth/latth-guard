<ol class="arena-steps">
    @foreach($steps as [$title, $text])
        <li class="arena-step">
            <span aria-hidden="true" @class(['arena-number', 'text-highlight' => $loop->first])>{{ $loop->iteration }}</span>
            <div>
                <h3 class="display text-[clamp(26px,2.4vw,32px)]">{{ $title }}</h3>
                <p class="mt-2 max-w-[320px]">{{ $text }}</p>
            </div>
        </li>
    @endforeach
</ol>
