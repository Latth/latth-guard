{{-- Kayıtlı posta kutuları --}}
@extends('layouts.panel')

@section('title', __('Mailboxes'))
@section('subtitle', __('Save a mailbox once, then pick it when you add an account. One mailbox can serve many accounts.'))

@section('actions')
    <x-back-link :href="route('store.accounts')">{{ __('Accounts') }}</x-back-link>
@endsection

@section('content')
    <div class="split">
        <div class="min-w-0">
            @forelse($mailboxes as $mailbox)
                <div class="list-row flex flex-wrap items-center gap-x-[18px] gap-y-3 first:border-t-0 first:pt-0">
                    <div class="flex min-w-0 flex-[1_1_240px] flex-col items-start gap-1.5">
                        <strong class="max-w-full [overflow-wrap:anywhere]">{{ $mailbox->email }}</strong>
                        <div class="flex flex-wrap items-center gap-2.5 text-[14.5px] text-muted">
                            @if($mailbox->accountTotal())
                                <a href="{{ route('store.accounts', ['search' => $mailbox->email]) }}" class="link">{{ trans_choice(':count account|:count accounts', $mailbox->accountTotal()) }}</a>
                            @else
                                {{ __('Not used yet') }}
                            @endif
                            @if($mailbox->token)<x-chip tone="green" icon="check">{{ __('Connected') }}</x-chip>@endif
                            @if($mailbox->needsMicrosoft())<a href="{{ route('store.mailboxes.edit', $mailbox) }}#mailbox"><x-chip tone="red" icon="mail">{{ __('Connect the mailbox') }}</x-chip></a>@endif
                        </div>
                    </div>
                    <span class="inline-flex gap-2">
                        <a href="{{ route('store.mailboxes.edit', $mailbox) }}" class="icon-btn" aria-label="{{ __('Edit :name', ['name' => $mailbox->email]) }}" title="{{ __('Edit') }}"><x-icon name="edit" /></a>
                        <x-delete-button :action="route('store.mailboxes.delete', $mailbox)" :label="__('Delete :name', ['name' => $mailbox->email])" :confirm="$mailbox->accountTotal() ? trans_choice('Delete :name? :count account gets no codes by email until you pick another mailbox.|Delete :name? :count accounts get no codes by email until you pick another mailbox.', $mailbox->accountTotal(), ['name' => $mailbox->email]) : __('Delete :name?', ['name' => $mailbox->email])" />
                    </span>
                </div>
            @empty
                <x-empty :title="__('No mailboxes yet')">{{ __('The mailboxes you enter while adding accounts are saved here too.') }}</x-empty>
            @endforelse
        </div>

        <form method="POST" action="{{ route('store.mailboxes.store') }}" class="card flex flex-col gap-[18px]" data-once>
            @csrf
            <x-heading>{{ __('Add a mailbox') }}</x-heading>
            {{-- Yukarıdaki döngüden kalan kutu forma yazılmasın --}}
            @include('includes.mailbox-fields', ['mailbox' => null])
            <button type="submit" class="btn btn-primary"><x-icon name="plus" />{{ __('Add') }}</button>
        </form>
    </div>
@endsection
