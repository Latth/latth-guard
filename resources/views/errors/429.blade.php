@extends('errors.layout', ['code' => 429, 'title' => __('That was too fast'), 'text' => __('You tried too many times. Wait a minute and try again.')])

@section('buttons')
    <a href="/" class="btn btn-primary">{{ __('Home page') }}</a>
@endsection
