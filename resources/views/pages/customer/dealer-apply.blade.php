@extends('layouts.customer')

@section('title', __('Become a dealer'))

@section('content')
    <div class="grid items-start gap-10 py-2 lg:grid-cols-2 lg:gap-16">
        <div>
            <h1 class="hero-title mb-4 !text-[clamp(38px,5vw,62px)]">{{ __('Open your own store.') }}</h1>
            <p class="mb-7 max-w-[460px] text-lg text-muted">{{ __('We provide the game accounts. You create keys and sell them on your own page.') }}</p>
            <ul class="max-w-[460px]">
                @foreach(['store' => __('A store page with your own name and address'), 'key' => __('Create keys within your quota'), 'chart' => __('Follow your sales and usage')] as $icon => $text)
                    <li class="flex gap-3.5 border-t border-line py-[15px] text-[16.5px]"><x-icon :name="$icon" size="20" class="mt-0.5 text-highlight" />{{ $text }}</li>
                @endforeach
            </ul>
        </div>

        <form method="POST" action="{{ route('dealer.apply.submit') }}" class="card flex w-full max-w-[500px] flex-col gap-5 md:!p-[30px]" data-once>
            @csrf
            <x-field :label="__('Invite code')" name="ref_code" :value="$refCode" mono required maxlength="12" autocomplete="off" :hint="__('You get it from the store that invited you.')" />
            <x-field :label="__('Store name')" name="store_name" required maxlength="100" />
            <x-field :label="__('Email')" name="admin_email" type="email" required maxlength="255" autocomplete="email" :hint="__('Your login codes will be sent here.')" />
            <x-field :label="__('Your message')" name="message" rows="4" maxlength="500" :placeholder="__('Where do you sell?')" />
            <button type="submit" class="btn btn-primary btn-lg">{{ __('Send application') }}</button>
        </form>
    </div>
@endsection
