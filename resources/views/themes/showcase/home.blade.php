@extends('layouts.customer')

@section('title', __('Redeem key'))

@section('content')
    <div class="flex flex-col gap-5">
        @include('themes.showcase.hero', ['title' => __('Enter your key, start playing.'), 'games' => $covers])
        @include('themes.showcase.steps')
    </div>
@endsection
