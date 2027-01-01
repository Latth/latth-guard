<div class="inline-flex self-start overflow-hidden rounded-lg border border-line" aria-label="{{ __('Language') }}" role="group">
    @foreach(config('guard.locales') as $code => $name)
        <a href="{{ route('switch.lang', $code) }}" lang="{{ $code }}" title="{{ $name }}"
            @if(app()->getLocale() === $code) aria-current="true" @endif
            class="grid min-h-[42px] min-w-11 place-items-center text-[13.5px] font-bold uppercase {{ app()->getLocale() === $code ? 'bg-surface-3' : 'text-muted hover:text-fg' }}">{{ $code }}</a>
    @endforeach
</div>
