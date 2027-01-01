@extends('layouts.panel')

@section('title', __('API keys'))
@section('subtitle', __('Generate keys and get codes from your own site or bot.'))

@section('actions')
    <a href="#new-key" class="btn btn-primary"><x-icon name="plus" />{{ __('New API key') }}</a>
@endsection

@section('content')
    @if($new = session('new_api_key'))
        <div class="split-card">
            <div class="split-body">
                <h2 class="display mb-1.5 text-[22px]">{{ __('Your new key is ready') }}</h2>
                <p class="mb-3.5 text-muted">{{ __('Copy it now. It is not shown again after you leave this page.') }}</p>
                <div class="font-mono text-lg font-bold tracking-tight [overflow-wrap:anywhere]">{{ $new['key'] }}</div>
            </div>
            <div class="split-side">
                <x-copy-button :value="$new['key']" class="btn-primary">{{ __('Copy') }}</x-copy-button>
                <span class="text-[15px] text-muted [overflow-wrap:anywhere]">{{ $new['name'] }}</span>
            </div>
        </div>
    @endif

    @if($apiKeys->isEmpty())
        <x-empty :title="__('No API keys yet')">{{ __('Create one below when you want to connect a site or a bot.') }}</x-empty>
    @else
        <div class="table-wrap">
            <table class="data-table">
                <caption class="sr-only">{{ __('API keys') }}</caption>
                <thead><tr><th scope="col">{{ __('Name') }}</th><th scope="col">{{ __('Key') }}</th><th scope="col">{{ __('Allowed domain') }}</th><th scope="col">{{ __('Last used') }}</th><th scope="col" class="end">{{ __('Actions') }}</th></tr></thead>
                <tbody>
                    @foreach($apiKeys as $apiKey)
                        <tr>
                            <th scope="row" class="!font-[650] [overflow-wrap:anywhere]">{{ $apiKey->name }}</th>
                            <td class="font-mono text-[13px] text-muted">{{ \App\Models\ApiKey::PREFIX }} •••• {{ $apiKey->last_four }}</td>
                            <td>{{ $apiKey->allowed_domain ?: __('Any') }}</td>
                            <td class="text-[14.5px] text-muted">{{ \App\Utils\Format::ago($apiKey->last_used_at) ?: __('None yet') }}</td>
                            <td class="end">
                                <span class="inline-flex items-center gap-2.5">
                                    <x-toggle :action="route('store.api-keys.toggle', $apiKey)" method="PUT" :on="$apiKey->status" :label="__(':name is on', ['name' => $apiKey->name])" />
                                    <x-delete-button :action="route('store.api-keys.delete', $apiKey)" :label="__('Delete :name', ['name' => $apiKey->name])" :confirm="__('Delete :name? Everything that uses this key stops working.', ['name' => $apiKey->name])" />
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div class="grid items-start gap-6 xl:grid-cols-2">
        <form id="new-key" method="POST" action="{{ route('store.api-keys.store') }}" class="card flex flex-col gap-[18px]" data-once>
            @csrf
            <x-heading>{{ __('New API key') }}</x-heading>
            <x-field :label="__('Name')" name="name" required maxlength="100" :placeholder="__('Discord bot')" :hint="__('So you know where it is used.')" />
            <x-field :label="__('Allowed domain')" name="allowed_domain" maxlength="255" placeholder="shop.example.com" :hint="__('Only for keys used inside a web page. Leave it empty for a bot or a server.')" />
            <button type="submit" class="btn btn-primary self-start"><x-icon name="plus" />{{ __('Create') }}</button>
        </form>
        <div class="flex min-w-0 flex-col gap-3.5">
            <x-heading :sub="__('Send the key in the request header.')">{{ __('How to use it') }}</x-heading>
            <pre class="overflow-x-auto rounded-lg border border-line bg-ground p-5 font-mono text-[13px] leading-relaxed tracking-tight"><span class="text-ice">POST</span> {{ url('/api/games') }}
Authorization: Bearer <span class="text-brass">{{ \App\Models\ApiKey::PREFIX }}••••</span></pre>
            <a href="{{ route('api.docs') }}" class="link inline-flex min-h-11 items-center font-[650]">{{ __('See the API guide') }}</a>
        </div>
    </div>
@endsection
