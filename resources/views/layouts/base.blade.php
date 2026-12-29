<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · {{ $business->business_name }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="preload" href="{{ asset('fonts/barlow-condensed-700.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('css/equeue.css') }}?v={{ filemtime(public_path('css/equeue.css')) }}">
    <style>:root { --signal: {{ $business->accent }}; --on-signal: {{ $business->onAccent() }}; }</style>
</head>
<body class="@yield('body-class')" data-refresh="@yield('refresh', 0)">
    @yield('body')
    <p id="announce" class="sr-only" role="status">@yield('announce')</p>
    <p id="offline" role="alert" hidden>No connection. What you see may be out of date.</p>
    <script src="{{ asset('js/equeue.js') }}?v={{ filemtime(public_path('js/equeue.js')) }}"></script>
</body>
</html>
