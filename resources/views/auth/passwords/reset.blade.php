@extends('layouts.app')

@section('title', 'Choose a new password')
@section('main-class', 'page narrow')

@section('content')
    <h1>Choose a new password</h1>
    <form method="POST" action="{{ route('password.update') }}" class="stack">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <label class="field">Email<input type="email" name="email" value="{{ $email ?? old('email') }}" autocomplete="username" required></label>
        <label class="field">New password<input type="password" name="password" minlength="8" autocomplete="new-password" required autofocus></label>
        <label class="field">New password again<input type="password" name="password_confirmation" minlength="8" autocomplete="new-password" required></label>
        <button class="main">Save password</button>
    </form>
@endsection
