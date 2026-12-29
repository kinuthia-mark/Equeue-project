@extends('layouts.app')

@section('title', 'Get a ticket')
@section('main-class', 'page narrow')

@section('content')
    @if (! $business->accepting || $services->isEmpty())
        <h1>We are not taking new tickets right now</h1>
        <p class="lead">If you already have a ticket, its page still works. Otherwise, please ask a member of staff.</p>
    @else
        <h1>Get a ticket</h1>
        <p class="lead">Wait wherever you like. Your ticket shows when to come back.</p>

        <form method="POST" action="{{ route('submit') }}" class="stack">
            @csrf
            <fieldset class="choices">
                <legend>What do you need?</legend>
                @foreach ($services as $service)
                    <label>
                        <input type="radio" name="service" value="{{ $service->slug }}" required @checked(old('service', $services->count() === 1 ? $service->slug : null) === $service->slug)>
                        <strong>{{ $service->name }}</strong>
                        <span>{{ $service->waiting ? "{$service->waiting} waiting, about {$service->estimate} min" : 'No one waiting' }}</span>
                    </label>
                @endforeach
            </fieldset>
            <label class="field">Your name
                <input name="name" value="{{ old('name') }}" autocomplete="name" maxlength="255" required>
            </label>
            <label class="field">Email (optional)
                <input name="email" type="email" value="{{ old('email') }}" autocomplete="email" maxlength="255" aria-describedby="email-help">
                <small id="email-help">We email you once, when it is your turn.</small>
            </label>
            <button class="main">Get my ticket</button>
        </form>
    @endif
@endsection
