@extends('layouts.base')

@section('body')
    <header class="bar">
        <a class="brand" href="{{ route('home') }}">{{ $business->business_name }}</a>
        @yield('bar')
        @auth
            <nav aria-label="Staff">
                <a href="{{ route('staff') }}" @if (request()->routeIs('staff')) aria-current="page" @endif>Counter</a>
                @can('admin')
                    <a href="{{ route('settings') }}" @if (request()->routeIs('settings')) aria-current="page" @endif>Settings</a>
                @endcan
                <a href="{{ route('board') }}" target="_blank">TV board</a>
            </nav>
            <form method="POST" action="{{ route('logout') }}">@csrf<button>Log out</button></form>
        @else
            <nav aria-label="Staff"><a href="{{ route('login') }}">Staff login</a></nav>
        @endauth
    </header>
    @include('layouts.messages')
    <main class="@yield('main-class', 'page')">@yield('content')</main>
@endsection
