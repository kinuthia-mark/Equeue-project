@extends('layouts.base')

@php
    use App\Models\QueueEntry;

    $live = $entry->isFromToday();
    $waiting = $live && $entry->status === QueueEntry::WAITING;
    $called = $live && $entry->status === QueueEntry::IN_SERVICE;
    $headline = match (true) {
        $called => "Go to {$entry->counter->name}",
        $waiting && $ahead === 0 => 'You are next',
        $waiting => $ahead.' '.Str::plural('person', $ahead).' ahead of you',
        $entry->status === QueueEntry::COMPLETED => 'You have been served',
        $entry->status === QueueEntry::CANCELLED => 'You left the queue',
        $entry->status === QueueEntry::NO_SHOW => 'You missed your turn',
        default => 'This ticket is from an earlier day',
    };
@endphp

@section('title', "$headline, {$entry->queue_number}")
@section('body-class', 'on-line')
@section('refresh', $waiting || $called ? 5 : 0)
{{-- The call time makes a repeated call a new announcement. --}}
@section('announce', $called ? "$headline. Called at {$entry->last_called_at->format('H:i:s')}." : $headline)

@section('body')
    @if ($called)
        <main id="ticket" class="called" data-live data-called="{{ $entry->last_called_at->timestamp }}">
            <p class="brand">{{ $business->business_name }}</p>
            <h1 style="--len: {{ max(array_map('mb_strlen', explode(' ', $entry->counter->name))) }}">Go to <span>{{ $entry->counter->name }}</span></h1>
            <p class="num">{{ $entry->queue_number }}</p>
            <p>{{ $entry->serviceLabel() }}. Show this screen when you get there.</p>
            <footer>Called at {{ $entry->last_called_at->format('H:i') }}</footer>
        </main>
    @else
        <main id="ticket" class="ticket" data-live>
            <section class="top">
                <p class="brand">{{ $business->business_name }}</p>
                <p class="num">{{ $entry->queue_number }}</p>
                <p>{{ $entry->serviceLabel() }}</p>
            </section>
            <section class="stub">
                @if (session('error'))<p class="message error" role="alert">{{ session('error') }}</p>@endif
                <div>
                    <h1>{{ $headline }}</h1>
                    @if ($waiting)
                        <p class="muted">{{ $estimate ? "About {$estimate} minutes." : 'It could be any moment now.' }} This page updates by itself.</p>
                    @elseif ($entry->status === QueueEntry::NO_SHOW)
                        <p class="muted">We called you, but you were not at the counter. Ask a member of staff, or get a new ticket.</p>
                    @endif
                </div>
                @if ($waiting)
                    <ol class="line" aria-label="The line for {{ $entry->serviceLabel() }}">
                        @foreach ($serving as $other)
                            <li><span class="num">{{ $other->queue_number }}</span><span>At {{ $other->counter->name }}</span></li>
                        @endforeach
                        @foreach ($line as $number)
                            <li><span class="num">{{ $number }}</span><span class="muted">{{ $loop->first ? 'Next' : 'Waiting' }}</span></li>
                        @endforeach
                        @if ($more)
                            <li class="muted">{{ $more }} more {{ Str::plural('person', $more) }}</li>
                        @endif
                        <li class="you"><span class="num">{{ $entry->queue_number }}</span><span>You</span></li>
                    </ol>
                    <div class="foot">
                        <p class="muted">Keep this page open, or bookmark it to come back.</p>
                        <form method="POST" action="{{ route('status.leave', $entry) }}" data-confirm="Leave the queue? You will lose your place.">
                            @csrf
                            <button id="leave">Leave the queue</button>
                        </form>
                    </div>
                @else
                    <div class="foot"><a class="button main" href="{{ route('home') }}">Get a new ticket</a></div>
                @endif
            </section>
        </main>
    @endif
@endsection
