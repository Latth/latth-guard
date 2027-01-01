@extends('pages.customer.auth.layout', ['covers' => ['hourglass' => '', 'root' => 'mt-[70px]']])

@section('title', __('Log in'))
@section('headline', __('Your games are waiting.'))
@section('intro', __('Log in and keep all your keys and accounts in one place.'))

@section('form')
    <form method="POST" action="{{ route('customer.login.post') }}" class="flex flex-col gap-4">
        @csrf
        <x-field :label="__('Username')" name="username" required autocomplete="username" autocapitalize="none" />
        <x-field :label="__('Password')" name="password" type="password" required autocomplete="current-password" />
        <x-check name="remember" checked>{{ __('Remember me') }}</x-check>
        <button type="submit" class="btn btn-primary btn-lg">{{ __('Log in') }}</button>
    </form>
    <p class="text-muted">{{ __('No account yet?') }} <a href="{{ route('customer.register') }}" class="link">{{ __('Create one') }}</a></p>
@endsection
