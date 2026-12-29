@extends('layouts.app')

@section('title', $serving ? "Serving {$serving->queue_number}" : $counter->name)
@section('main-class', 'desk')
@section('refresh', 4)

@section('bar')
    <form method="POST" action="{{ route('staff.counter') }}" class="at">
        @csrf
        <label for="counter">You are at</label>
        <select id="counter" name="counter" data-submit>
            @if (! $counter->active)<option selected disabled>{{ $counter->name }} (off)</option>@endif
            @foreach ($counters as $option)
                <option value="{{ $option->id }}" @selected($option->is($counter))>{{ $option->name }}</option>
            @endforeach
        </select>
        <noscript><button>Change</button></noscript>
    </form>
@endsection

@section('content')
    <section class="now" id="now" data-live>
        @if ($serving)
            @php($minutes = (int) $serving->called_at->diffInMinutes(now()))
            <p>Serving now{{ $minutes ? ", $minutes ".Str::plural('minute', $minutes) : '' }}</p>
            <h1 class="num">{{ $serving->queue_number }}</h1>
            <p class="who">{{ $serving->name ?? 'Walk-in' }}</p>
            <p class="muted">{{ $serving->serviceLabel() }}</p>
            <div class="actions">
                <form method="POST" action="{{ route('staff.complete', $serving) }}">@csrf<button id="done" class="solid">Done</button></form>
                <form method="POST" action="{{ route('staff.recall', $serving) }}">@csrf<button id="recall">Call again</button></form>
                <form method="POST" action="{{ route('staff.no-show', $serving) }}">@csrf<button id="no-show">Didn't show up</button></form>
            </div>
        @else
            <h1>{{ $counter->name }} is free</h1>
            <p class="lead">{{ $line->isEmpty() ? 'No one is waiting.' : "Next is {$line[0]->queue_number}, {$line[0]->serviceLabel()}." }}</p>
        @endif
        <form method="POST" action="{{ route('staff.call-next') }}" class="call">
            @csrf
            <button id="call" class="main" @disabled($serving || $line->isEmpty())>Call next</button>
        </form>
    </section>

    <section class="waiting">
        <div id="line" data-live>
            <h2>{{ $line->count() }} waiting</h2>
            <table>
                <caption class="sr-only">People waiting for {{ $counter->name }}, longest first</caption>
                @foreach ($line as $entry)
                    <tr>
                        <th scope="row" class="num">{{ $entry->queue_number }}</th>
                        <td>{{ $entry->name ?? 'Walk-in' }}<small>{{ $entry->serviceLabel() }}</small></td>
                        <td class="muted">{{ (int) $entry->created_at->diffInMinutes(now()) }} min</td>
                    </tr>
                @endforeach
            </table>
            <p class="muted">{{ $servedToday }} served today at all counters.</p>
        </div>
        <details>
            <summary class="button">Add a walk-in</summary>
            <form method="POST" action="{{ route('staff.walk-in') }}" class="stack">
                @csrf
                <label class="field">Service
                    <select name="service" required>
                        @foreach ($services as $service)<option value="{{ $service->slug }}">{{ $service->name }}</option>@endforeach
                    </select>
                </label>
                <label class="field">Name (optional)<input name="name" maxlength="255" autocomplete="off"></label>
                <button class="solid">Give them a number</button>
            </form>
        </details>
    </section>
@endsection
