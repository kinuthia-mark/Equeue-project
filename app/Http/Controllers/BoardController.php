<?php

namespace App\Http\Controllers;

use App\Models\QueueEntry;

/**
 * The public board for a TV in the waiting room. It needs no login and shows
 * only ticket numbers, never names or emails.
 */
class BoardController extends Controller
{
    public function __invoke()
    {
        // People still at a counter come first, so quick visits elsewhere
        // never push a current call off the screen.
        $calls = QueueEntry::with('counter', 'offering')->today()
            ->whereNotNull('last_called_at')
            ->whereIn('status', [QueueEntry::IN_SERVICE, QueueEntry::COMPLETED])
            ->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END', [QueueEntry::IN_SERVICE])
            ->orderByDesc('last_called_at')->orderByDesc('id')
            ->limit(6)->get();

        $next = QueueEntry::today()->where('status', QueueEntry::WAITING)
            ->orderBy('id')->limit(6)->pluck('queue_number');

        return view('board', compact('calls', 'next'));
    }
}
