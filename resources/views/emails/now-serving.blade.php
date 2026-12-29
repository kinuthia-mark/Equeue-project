<p>Hello{{ $entry->name ? ' '.$entry->name : '' }},</p>
<p>It's your turn at {{ $business->business_name }}. Please go to <strong>{{ $entry->counter->name }}</strong>.</p>
<p>Your ticket is <strong>{{ $entry->queue_number }}</strong>, {{ $entry->serviceLabel() }}: <a href="{{ route('status', $entry) }}">open your ticket</a>.</p>
