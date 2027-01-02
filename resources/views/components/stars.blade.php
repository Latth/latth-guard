@props(['rating', 'size' => 17])

<span role="img" aria-label="{{ __(':rating out of 5 stars', ['rating' => $rating]) }}" class="inline-flex gap-0.5">
    @for($i = 1; $i <= 5; $i++)
        <svg aria-hidden="true" width="{{ $size }}" height="{{ $size }}" viewBox="0 0 24 24" class="{{ $i <= round($rating) ? 'fill-highlight' : 'fill-surface-3' }}"><path d="m12 2.8 2.8 5.9 6.4.8-4.7 4.4 1.2 6.4L12 17.2l-5.7 3.1 1.2-6.4L2.8 9.5l6.4-.8z"/></svg>
    @endfor
</span>
