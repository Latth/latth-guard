@extends('layouts.customer', ['look' => new \App\Utils\Look])

@section('title', 'API')

@section('content')
    <article dir="ltr" class="prose-doc mx-auto w-full max-w-[860px]">{!! $html !!}</article>
@endsection
