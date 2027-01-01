{{-- Posta kutusunu düzenleme ve Outlook bağlantısı --}}
@extends('layouts.panel')

@section('title', __('Mailbox'))
@section('subtitle', $mailbox->email)

@section('actions')
    <x-back-link :href="route('store.mailboxes')">{{ __('Mailboxes') }}</x-back-link>
@endsection

@section('content')
    <div class="max-w-[760px]">
        <form id="mailbox-form" method="POST" action="{{ route('store.mailboxes.update', $mailbox) }}" data-once>
            @csrf
            @method('PUT')
            <section class="form-section">
                <x-heading size="text-[19px]" :sub="trans_choice('{0} No account uses this mailbox yet.|{1} :count account uses it. A change applies to it at once.|[2,*] :count accounts use it. A change applies to all of them.', $mailbox->accountTotal())">{{ __('Sign-in details') }}</x-heading>
                <div class="grid min-w-0 items-start gap-4 sm:grid-cols-2">@include('includes.mailbox-fields')</div>
            </section>
        </form>

        @if($connectsMicrosoft)
            @include('includes.microsoft-mailbox')
        @endif

        <div class="flex flex-wrap gap-3 border-t border-line pt-6">
            <button type="submit" form="mailbox-form" class="btn btn-primary btn-lg">{{ __('Save') }}</button>
            <a href="{{ route('store.mailboxes') }}" class="btn btn-lg">{{ __('Cancel') }}</a>
        </div>
    </div>
@endsection
