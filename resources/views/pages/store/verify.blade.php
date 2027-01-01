@extends('pages.store.auth-layout')

@section('title', __('Enter the code'))
@section('intro', trans_choice('If :email is registered, the code is on its way. It works for :count minute.|If :email is registered, the code is on its way. It works for :count minutes.', config('guard.login_code.minutes'), ['email' => session('email') ?? __('your email')]))

@section('form')
    <div class="split-card">
        <form method="POST" action="{{ route('store.verify-otp') }}" class="split-body flex flex-col gap-[18px]" data-once>
            @csrf
            <label for="otp_code" class="font-[650]">{{ __('6-digit code') }}</label>
            <div class="code-boxes">
                <input id="otp_code" name="otp_code" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required autofocus autocomplete="one-time-code" @error('otp_code') aria-invalid="true" aria-describedby="otp-error" @enderror>
            </div>
            @error('otp_code')
                <p id="otp-error" role="alert" class="font-[680] text-coral">{{ $message }}</p>
            @enderror
            <button type="submit" class="btn btn-primary btn-lg">{{ __('Open the panel') }}<x-icon name="arrow" /></button>
        </form>
    </div>
    <div class="flex flex-wrap items-center justify-between gap-3">
        @if($email = session('email'))
            <form method="POST" action="{{ route('store.send-code') }}" data-once>
                @csrf
                <input type="hidden" name="admin_email" value="{{ $email }}">
                <button type="submit" class="btn"><x-icon name="ref" />{{ __('Send the code again') }}</button>
            </form>
        @endif
        <x-back-link :href="route('store.login')">{{ __('Change the email') }}</x-back-link>
    </div>
@endsection
