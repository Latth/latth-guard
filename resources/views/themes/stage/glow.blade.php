{{-- Girişteki görselin altına yayılan ışığı --}}
<div class="stage-glow" aria-hidden="true">
    @foreach($slides as $account)
        <div data-slide="{{ $loop->index }}" @class(['stage-slide', 'is-on' => $loop->first]) :class="{ 'is-on': current === {{ $loop->index }} }"><x-art :account="$account" :later="! $loop->first" :lazy="false" /></div>
    @endforeach
</div>
