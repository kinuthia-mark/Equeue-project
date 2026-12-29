@extends('layouts.app')

@section('title', 'Reset your password')
@section('main-class', 'page narrow')

@section('content')
    <h1>Reset your password</h1>
    <p class="lead">Enter your staff email and we will send you a link.</p>
    <form method="POST" action="{{ route('password.email') }}" class="stack">
        @csrf
        <label class="field">Email<input type="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus></label>
        <button class="main">Send the link</button>
    </form>
@endsection
