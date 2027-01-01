@extends('errors.layout', ['code' => 404, 'title' => __('Page not found'), 'text' => __('The link may be old or incomplete. If you have a key, enter it on the home page.')])

@section('buttons')
    <a href="/" class="btn btn-primary"><x-icon name="key" />{{ __('Enter a key') }}</a>
    <a href="/account/games" class="btn">{{ __('My games') }}</a>
@endsection
