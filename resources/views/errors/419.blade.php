@extends('errors.layout', ['code' => 419, 'title' => __('This page is out of date'), 'text' => __('The page was open for too long. Go back, reload it and try again.')])

@section('buttons')
    <a href="/" class="btn btn-primary">{{ __('Home page') }}</a>
@endsection
