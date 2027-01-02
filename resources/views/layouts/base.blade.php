{{-- look: müşteri sayfalarının teması; verilmezse Sade görünür (panel, hata sayfaları) --}}
@php $look ??= new \App\Utils\Look; @endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ \App\Services\LanguageService::direction(app()->getLocale()) }}" data-theme="{{ $look->theme->value }}" @if(! $look->motion) data-motion="off" @endif style="{{ $look->style() }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="{{ $look->theme->ground() }}">
    <title>@hasSection('title')@yield('title') - @endif{{ config('app.name') }}</title>
    <link rel="icon" href="{{ config('guard.logo_url') ?: asset('favicon.svg') }}">
    @vite($look->assets())
</head>

<body>
    @yield('body')
</body>

</html>
