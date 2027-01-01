@extends('pages.store.auth-layout')

@section('title', __('Log in to your store'))
@section('intro', __('There is no password. We send a 6-digit code to your email.'))

@section('form')
    <form method="POST" action="{{ route('store.send-code') }}" class="card flex flex-col gap-4" data-once>
        @csrf
        <x-field :label="__('Store email')" name="admin_email" type="email" required autocomplete="email" autofocus />
        <button type="submit" class="btn btn-primary btn-lg"><x-icon name="mail" />{{ __('Send the code') }}</button>
    </form>
    <p class="text-muted">{{ __('No store yet?') }} <a href="{{ route('dealer.apply') }}" class="link">{{ __('Apply to become a dealer') }}</a></p>
@endsection
