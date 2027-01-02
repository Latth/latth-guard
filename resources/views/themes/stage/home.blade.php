@extends('layouts.customer', ['bleed' => true])

@section('title', __('Redeem key'))

@section('content')
    @php $slides = $covers->filter->wideCovers()->take(4)->values(); @endphp
    <div class="stage" x-data="slideshow({{ Js::from(['count' => $slides->count(), 'auto' => $look->motion]) }})">
        @include('themes.stage.hero', ['title' => __('Enter your key, start playing.')])

        <div class="relative">
            @include('themes.stage.glow')
            <div class="wrap relative pt-16">@include('themes.stage.steps')</div>
        </div>
    </div>
@endsection
