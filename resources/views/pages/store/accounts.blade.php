@extends('layouts.panel')

@section('title', __('Accounts'))
@section('subtitle', __('The game accounts your keys open.'))

@section('actions')
    @if($accounts->total() > 0)
        <a href="{{ route('store.download-accounts-json') }}" class="btn btn-secondary" title="{{ __('The file contains passwords.') }}"><x-icon name="down" />{{ __('Download JSON') }}</a>
    @endif
    <a href="{{ route('store.mailboxes') }}" class="btn btn-secondary"><x-icon name="mail" />{{ __('Mailboxes') }}</a>
    <a href="{{ route('store.add-account') }}" class="btn btn-primary"><x-icon name="plus" />{{ __('Add account') }}</a>
@endsection

@section('content')
    @if($accounts->isNotEmpty() || request('search'))
        <x-search :label="__('Search accounts')" :placeholder="__('Game or username')" />
    @endif

    @if($accounts->isEmpty())
        <x-empty :title="request('search') ? __('No accounts found') : __('No accounts yet')">{{ request('search') ? __('Try another game name or username.') : __('Add your first game account, then generate keys for it.') }}</x-empty>
    @else
        <div class="table-wrap">
            <table class="data-table">
                <caption class="sr-only">{{ __('Accounts') }}</caption>
                <thead><tr><th scope="col">{{ __('Game') }}</th><th scope="col">{{ __('Username') }}</th><th scope="col">{{ __('Login code') }}</th><th scope="col">{{ __('Store page') }}</th><th scope="col" class="end">{{ __('Actions') }}</th></tr></thead>
                <tbody>
                    @foreach($accounts as $account)
                        <tr>
                            <th scope="row"><x-game :account="$account" :sub="$account->platform_name" /></th>
                            <td class="font-mono text-sm [overflow-wrap:anywhere]">{{ $account->username }}</td>
                            <td>
                                @foreach($account->logins() as $id => $login)
                                    @php $types = $login->codeTypes(); @endphp
                                    <div @class(['mt-3' => $id === 'linked'])>
                                        @if($account->linkedLogin)<strong class="block text-[14.5px] font-[650]">{{ $login->serviceName() }}</strong>@endif
                                        @foreach($types ?: ['none'] as $type)
                                            <span class="flex items-center gap-2"><x-icon :name="['email' => 'mail', 'totp' => 'shield', 'none' => 'check'][$type]" size="16" class="text-muted" />{{ ['email' => __('Email code'), 'totp' => __('2FA code'), 'none' => __('No code')][$type] }}</span>
                                        @endforeach
                                        @if($login->email_code)
                                            @if(! $login->mailbox)
                                                <a href="{{ route('store.accounts.edit', $account) }}" class="mt-1.5 inline-block"><x-chip tone="red" icon="mail">{{ __('Choose a mailbox') }}</x-chip></a>
                                            @elseif($login->mailbox->needsMicrosoft())
                                                <a href="{{ route('store.mailboxes.edit', $login->mailbox) }}#mailbox" class="mt-1.5 inline-block"><x-chip tone="red" icon="mail">{{ __('Connect the mailbox') }}</x-chip></a>
                                            @else
                                                <span class="block text-[13.5px] text-muted [overflow-wrap:anywhere]">{{ $login->mailbox->email }}</span>
                                            @endif
                                        @endif
                                    </div>
                                @endforeach
                            </td>
                            <td>
                                @if($account->show_for_all)
                                    <x-chip tone="green">{{ __('Everyone') }}</x-chip>
                                @else
                                    <x-chip tone="yellow" icon="lock">{{ __('Own key') }}</x-chip>
                                @endif
                            </td>
                            <td class="end">
                                <span class="inline-flex gap-2">
                                    <a href="{{ route('store.accounts.edit', $account) }}" class="icon-btn" aria-label="{{ __('Edit :name', ['name' => $account->title]) }}" title="{{ __('Edit') }}"><x-icon name="edit" /></a>
                                    <x-delete-button :action="route('store.delete-account', $account)" :label="__('Delete :name', ['name' => $account->title])" :confirm="__('Delete :name? Customers lose access to it at once.', ['name' => $account->title])" />
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $accounts->links() }}
    @endif
@endsection
