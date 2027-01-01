@extends('layouts.panel')

@section('title', __('Reviews'))
@section('subtitle', __('The ones you turn on are shown on your store page.'))

@section('content')
    <div class="split">
        <div>
            @forelse($reviews as $review)
                <div class="list-row flex flex-wrap gap-[18px] first:border-t-0 first:pt-0">
                    <div class="flex min-w-0 flex-[1_1_280px] flex-col gap-2">
                        <div class="flex flex-wrap items-center gap-2.5"><x-stars :rating="$review->rating" /><strong>{{ $review->reviewer_name }}</strong><span class="text-[14.5px] text-muted">{{ \App\Utils\Format::date($review->created_at) }}</span></div>
                        <p class="text-[16.5px] [overflow-wrap:anywhere] {{ $review->status ? '' : 'text-muted' }}">{{ $review->review_text }}</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-[14.5px] text-muted">{{ $review->status ? __('On the page') : __('Hidden') }}</span>
                        <x-toggle :action="route('store.reviews.toggle', $review)" :on="$review->status" :label="__('Show the review by :name', ['name' => $review->reviewer_name])" />
                        <x-delete-button :action="route('store.reviews.delete', $review)" :label="__('Delete the review by :name', ['name' => $review->reviewer_name])" :confirm="__('Delete the review by :name?', ['name' => $review->reviewer_name])" />
                    </div>
                </div>
            @empty
                <x-empty :title="__('No reviews yet')">{{ __('Add what your customers told you.') }}</x-empty>
            @endforelse
        </div>

        <form method="POST" action="{{ route('store.reviews.store') }}" class="card flex flex-col gap-[18px]" data-once>
            @csrf
            <x-heading :sub="__('Write a real customer\'s review in their own words.')">{{ __('Add a review') }}</x-heading>
            <x-field :label="__('Name')" name="reviewer_name" required maxlength="100" />
            <x-field :label="__('Rating')" name="rating" value="5" :options="collect([5, 4, 3, 2, 1])->mapWithKeys(fn ($rating) => [$rating => trans_choice(':count star|:count stars', $rating)])" />
            <x-field :label="__('Review')" name="review_text" rows="4" required maxlength="500" />
            <button type="submit" class="btn btn-primary"><x-icon name="plus" />{{ __('Add') }}</button>
        </form>
    </div>
@endsection
