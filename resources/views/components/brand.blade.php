@props(['href' => route('home')])

<a href="{{ $href }}" {{ $attributes->class('display inline-flex min-h-11 items-center gap-2.5 text-[19px]') }}>
    <img src="{{ config('guard.logo_url') ?: asset('favicon.svg') }}" alt="" class="h-[30px] w-auto">
    {{ config('app.name') }}
</a>
