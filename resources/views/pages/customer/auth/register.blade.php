@extends('pages.customer.auth.layout', ['covers' => ['deep-route' => 'mt-[70px]', 'last-bend' => '']])

@section('title', __('Create account'))
@section('headline', __('Never lose a key.'))
@section('intro', __('Create an account and add the keys you buy. We do not ask for your email.'))

@section('form')
    <form method="POST" action="{{ route('customer.register.post') }}" class="flex flex-col gap-4">
        @csrf
        <x-field :label="__('Username')" name="username" :hint="__('Letters, numbers and underscores.')" required maxlength="50" pattern="[a-zA-Z0-9_]+" autocomplete="username" autocapitalize="none" />
        <x-field :label="__('Password')" name="password" type="password" :hint="__('At least 8 characters. It cannot be recovered, so write it down.')" required minlength="8" autocomplete="new-password" />
        <x-field :label="__('Password again')" name="password_confirmation" type="password" required minlength="8" autocomplete="new-password" />
        <button type="submit" class="btn btn-primary btn-lg">{{ __('Create account') }}</button>
    </form>
    <p class="text-muted">{{ __('Already have an account?') }} <a href="{{ route('customer.login') }}" class="link">{{ __('Log in') }}</a></p>
@endsection
