@extends('layouts.panel')

@section('title', __('Events'))
@section('subtitle', __('The ones you turn on are shown on your store page and account pages.'))

@section('content')
    <div class="split">
        <div class="flex flex-col gap-9">
            <section>
                <x-heading class="mb-4" :sub="__('Turn one on and the system keeps track of it.')">{{ __('Ready-made campaigns') }}</x-heading>
                @foreach($predefinedEvents as $event)
                    <div class="list-row flex items-start gap-4">
                        <x-icon :name="$event->reward_threshold ? 'gift' : 'mega'" size="24" class="mt-0.5 {{ $event->enabled ? 'text-brass' : 'text-muted' }}" />
                        <div class="min-w-0 flex-1"><h3 class="display text-lg">{{ __($event->title) }}</h3><p class="mt-1 text-muted text-pretty">{{ __($event->description) }}</p></div>
                        <x-toggle :action="route('store.events.predefined.toggle', $event)" method="PUT" :on="$event->enabled" :label="__($event->title)" />
                    </div>
                @endforeach
            </section>

            <section>
                <x-heading class="mb-4">{{ __('Your events') }}</x-heading>
                @forelse($events as $event)
                    <div class="list-row flex flex-wrap items-start gap-4">
                        <x-icon name="mega" size="24" class="mt-0.5 {{ $event->status ? 'text-brass' : 'text-muted' }}" />
                        <div class="min-w-0 flex-[1_1_200px]"><h3 class="display text-lg [overflow-wrap:anywhere]">{{ $event->title }}</h3><p class="mt-1 whitespace-pre-line text-muted [overflow-wrap:anywhere]">{{ $event->content }}</p></div>
                        <span class="flex items-center gap-2.5">
                            <x-toggle :action="route('store.events.toggle', $event)" method="PUT" :on="$event->status" :label="$event->title" />
                            <x-delete-button :action="route('store.events.destroy', $event)" :label="__('Delete :name', ['name' => $event->title])" :confirm="__('Delete :name?', ['name' => $event->title])" />
                        </span>
                    </div>
                @empty
                    <p class="text-muted">{{ __('You have not added an event yet.') }}</p>
                @endforelse
            </section>
        </div>

        <form method="POST" action="{{ route('store.events.store') }}" class="card flex flex-col gap-[18px]" data-once>
            @csrf
            <x-heading>{{ __('New event') }}</x-heading>
            <x-field :label="__('Title')" name="title" required maxlength="200" :placeholder="__('Weekend campaign')" />
            <x-field :label="__('Text')" name="content" rows="5" required maxlength="5000" :placeholder="__('What customers will read')" :hint="__('Plain text. Line breaks are kept.')" />
            <button type="submit" class="btn btn-primary"><x-icon name="mega" />{{ __('Publish') }}</button>
        </form>
    </div>
@endsection
