@extends('layouts.app')

@section('title', 'Staff login')
@section('main-class', 'page narrow')

@section('content')
    <h1>Staff login</h1>
    <form method="POST" action="{{ route('login') }}" class="stack">
        @csrf
        <label class="field">Email<input type="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus></label>
        <label class="field">Password<input type="password" name="password" autocomplete="current-password" required></label>
        <button class="main">Log in</button>
    </form>
    <p><a href="{{ route('password.request') }}">Forgot your password?</a></p>
@endsection
