@extends('pages.store.auth-layout')

@section('title', __('Log in to your store'))
@section('intro', __('You are logging in to :store. This link works once.', ['store' => $store->store_name]))

@section('form')
    <form method="POST" action="{{ route('store.use-login-link', $token) }}" class="card flex flex-col gap-4" data-once>
        @csrf
        <button type="submit" class="btn btn-primary btn-lg" autofocus>{{ __('Open the panel') }}<x-icon name="arrow" /></button>
    </form>
@endsection
