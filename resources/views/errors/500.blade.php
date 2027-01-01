@extends('errors.layout', ['code' => 500, 'title' => __('Something broke on our side'), 'text' => __('Your keys and accounts are safe. Try again in a minute.')])

@section('buttons')
    <a href="" class="btn btn-primary"><x-icon name="ref" />{{ __('Try again') }}</a>
    <a href="/" class="btn">{{ __('Home page') }}</a>
@endsection
