@extends('layouts.customer', ['bleed' => true])

@section('title', __('Redeem key'))

@section('content')
    @include('themes.arena.hero', ['title' => __('Enter your key, start playing.'), 'games' => $covers])
    <div class="mt-20 -mb-[92px]">@include('themes.arena.steps')</div>
@endsection
