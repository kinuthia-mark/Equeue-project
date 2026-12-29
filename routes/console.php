<?php

use App\Models\QueueEntry;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('equeue:forget-customers', function () {
    $cleared = QueueEntry::where('queue_date', '<', today()->subDays(config('equeue.keep_customer_details_days'))->toDateString())
        ->where(fn ($query) => $query->whereNotNull('name')->orWhereNotNull('email'))
        ->update(['name' => null, 'email' => null]);

    $this->info("Cleared names and emails from {$cleared} old tickets.");
})->purpose('Remove customer names and emails from old tickets, keeping the timings');

Schedule::command('equeue:forget-customers')->daily();
