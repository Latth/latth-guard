@extends('layouts.panel')

@section('title', __('Notices'))
@section('subtitle', __('Messages shown in all stores.'))

@section('content')
    <div class="split">
        <div>
            @forelse($notifications as $notice)
                <div class="list-row flex flex-wrap gap-4 first:border-t-0 first:pt-0">
                    <div class="flex min-w-0 flex-[1_1_260px] flex-col gap-2">
                        <div class="flex flex-wrap items-center gap-2">
                            @if($notice->status)<x-chip tone="green">{{ __('Live') }}</x-chip>@else<x-chip>{{ __('Off') }}</x-chip>@endif
                            @if($notice->public)<x-chip tone="blue" icon="globe">{{ __('Customers see it') }}</x-chip>@else<x-chip icon="store">{{ __('Stores only') }}</x-chip>@endif
                            <span class="text-[14.5px] text-muted">{{ \App\Utils\Format::ago($notice->created_at) }}</span>
                        </div>
                        <h2 class="display text-lg [overflow-wrap:anywhere]">{{ $notice->title }}</h2>
                        <p class="whitespace-pre-line text-muted [overflow-wrap:anywhere]">{{ $notice->content }}</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <x-toggle :action="route('superadmin.notifications.toggle', $notice)" method="PUT" :on="$notice->status" :label="__(':name is live', ['name' => $notice->title])" />
                        <a href="{{ route('superadmin.notifications', ['edit' => $notice->id]) }}" class="icon-btn" aria-label="{{ __('Edit :name', ['name' => $notice->title]) }}" title="{{ __('Edit') }}"><x-icon name="edit" /></a>
                        <x-delete-button :action="route('superadmin.notifications.delete', $notice)" :label="__('Delete :name', ['name' => $notice->title])" :confirm="__('Delete :name?', ['name' => $notice->title])" />
                    </div>
                </div>
            @empty
                <x-empty :title="__('No notices yet')">{{ __('Use one to announce maintenance or a change.') }}</x-empty>
            @endforelse
        </div>

        <form method="POST" action="{{ $editing->exists ? route('superadmin.notifications.update', $editing) : route('superadmin.notifications.store') }}" class="card flex flex-col gap-3.5" data-once>
            @csrf
            @if($editing->exists) @method('PUT') @endif
            <x-heading>{{ $editing->exists ? __('Edit notice') : __('New notice') }}</x-heading>
            <x-field :label="__('Title')" name="title" :value="$editing->title" required maxlength="255" :placeholder="__('Server maintenance')" />
            <x-field :label="__('Text')" name="content" :value="$editing->content" rows="4" required maxlength="5000" :placeholder="__('What is happening and when does it end?')" />
            <x-check name="public" :checked="$editing->public ?? false">{{ __('Customers see it too') }}</x-check>
            <x-check name="status" :checked="$editing->status ?? true">{{ __('Live') }}</x-check>
            <div class="flex flex-wrap gap-2.5">
                <button type="submit" class="btn btn-primary"><x-icon name="bell" />{{ __('Save') }}</button>
                @if($editing->exists)<a href="{{ route('superadmin.notifications') }}" class="btn">{{ __('Cancel') }}</a>@endif
            </div>
        </form>
    </div>
@endsection
