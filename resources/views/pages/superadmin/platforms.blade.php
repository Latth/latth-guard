@extends('layouts.panel')

@section('title', __('Platforms'))
@section('subtitle', __('The platforms stores can choose when adding an account.'))

@section('content')
    <div class="split">
        <div class="table-wrap">
            <table class="data-table">
                <caption class="sr-only">{{ __('Platforms') }}</caption>
                <thead><tr><th scope="col">{{ __('Platform') }}</th><th scope="col">{{ __('Accounts') }}</th><th scope="col" class="end">{{ __('Actions') }}</th></tr></thead>
                <tbody>
                    @foreach($platforms as $platform)
                        <tr>
                            <th scope="row" class="!font-[650]">{{ $platform->name }}</th>
                            <td>{{ trans_choice(':count account|:count accounts', $accountCounts[$platform->name] ?? 0) }}</td>
                            <td class="end">
                                <span class="inline-flex items-center gap-2.5">
                                    <x-toggle :action="route('superadmin.platforms.toggle', $platform)" method="PUT" :on="$platform->active" :label="__(':name is on', ['name' => $platform->name])" />
                                    <x-delete-button :action="route('superadmin.platforms.delete', $platform)" :label="__('Delete :name', ['name' => $platform->name])" :confirm="__('Delete :name?', ['name' => $platform->name])" />
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <form method="POST" action="{{ route('superadmin.platforms.store') }}" class="card flex flex-col gap-4" data-once>
            @csrf
            <x-heading>{{ __('Add a platform') }}</x-heading>
            <x-field :label="__('Name')" name="name" required maxlength="100" placeholder="Ubisoft Connect" />
            <x-check name="active" checked>{{ __('Stores can choose it') }}</x-check>
            <button type="submit" class="btn btn-primary"><x-icon name="plus" />{{ __('Add') }}</button>
        </form>
    </div>
@endsection
