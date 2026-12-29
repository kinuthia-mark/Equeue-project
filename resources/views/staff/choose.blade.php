@extends('layouts.app')

@section('title', 'Choose a counter')
@section('main-class', 'page narrow')

@section('content')
    @if ($counters->isEmpty())
        <h1>No counters are open</h1>
        @can('admin')
            <p class="lead">Add your services and at least one counter to start calling people.</p>
            <a class="button main" href="{{ route('settings') }}">Open settings</a>
        @else
            <p class="lead">Ask an admin to add a counter or switch one on.</p>
        @endcan
    @else
        <h1>Which counter are you at?</h1>
        <form method="POST" action="{{ route('staff.counter') }}" class="stack">
            @csrf
            @foreach ($counters as $option)
                <button name="counter" value="{{ $option->id }}" class="big">{{ $option->name }}</button>
            @endforeach
        </form>
    @endif
@endsection
