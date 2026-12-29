@extends('layouts.base')

@section('title', 'Now calling')
@section('body-class', 'board')
@section('refresh', 3)

@section('body')
    <header id="clock" data-live>
        <h1>{{ $business->business_name }}</h1>
        <span class="num">{{ now()->format('H:i') }}</span>
    </header>

    <main id="calls" data-live data-called="{{ $calls->max('last_called_at')?->timestamp }}" @class(['many' => $calls->count() > 4])>
        @forelse ($calls as $call)
            {{-- Highlighted only while the call is fresh, so amber always means "look up". --}}
            <div style="--len: {{ max(9, Str::length($call->counter?->name)) }}" @class([
                'row',
                'is-done' => $call->status !== 'in_service',
                'is-calling' => $call->status === 'in_service' && $call->last_called_at->gt(now()->subSeconds(90)),
            ])>
                <span class="num">{{ $call->queue_number }}</span>
                <span>{{ $call->serviceLabel() }}</span>
                <span class="num">{{ $call->counter?->name }}</span>
            </div>
        @empty
            <p class="empty">No one has been called yet</p>
        @endforelse
    </main>

    <footer>
        <div id="next" data-live>
            <span>Next</span>
            @forelse ($next as $number)<span class="num">{{ $number }}</span>@empty<span>No one is waiting</span>@endforelse
        </div>
        <button id="sound" type="button" hidden>Turn on sound</button>
        <span>Join from your phone: {{ preg_replace('#^https?://#', '', url('/')) }}</span>
    </footer>
@endsection
