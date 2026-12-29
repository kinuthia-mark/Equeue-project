<?php

namespace App\Http\Controllers;

use App\Mail\NowServing;
use App\Models\Counter;
use App\Models\QueueEntry;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

class StaffController extends Controller
{
    public function show(Request $request)
    {
        $counters = Counter::where('active', true)->orderBy('name')->get();
        $counter = $this->counter($request);
        $serving = $counter?->serving();

        // A counter that was switched off can still finish its last person.
        if (! $counter || (! $counter->active && ! $serving)) {
            return view('staff.choose', compact('counters'));
        }

        return view('staff.show', [
            'counter' => $counter,
            'counters' => $counters,
            'serving' => $serving,
            'line' => $counter->line()->with('offering')->get(),
            'services' => Service::open(),
            'servedToday' => QueueEntry::today()->where('status', QueueEntry::COMPLETED)->count(),
        ]);
    }

    public function chooseCounter(Request $request)
    {
        $data = $request->validate(['counter' => ['required', 'integer', Rule::exists('counters', 'id')->where('active', true)]]);
        $request->session()->put('counter_id', (int) $data['counter']);

        return redirect()->route('staff');
    }

    public function callNext(Request $request)
    {
        $counter = $this->counter($request);

        if (! $counter) {
            return $this->back('error', 'Choose your counter first.');
        }

        $entry = QueueEntry::callNext($counter);

        if (! $entry) {
            $serving = $counter->serving();

            return $this->back('error', match (true) {
                (bool) $serving => "Finish with {$serving->queue_number} first.",
                ! $counter->active => "{$counter->name} is switched off.",
                default => 'No one is waiting for this counter.',
            });
        }

        $this->notify($entry);

        return redirect()->route('staff');
    }

    public function recall(Request $request, QueueEntry $entry)
    {
        return $this->act($request, $entry, 'recall', "Called {$entry->queue_number} again.");
    }

    public function complete(Request $request, QueueEntry $entry)
    {
        return $this->act($request, $entry, 'complete', "{$entry->queue_number} is done.");
    }

    public function noShow(Request $request, QueueEntry $entry)
    {
        return $this->act($request, $entry, 'noShow', "{$entry->queue_number} marked as not here.");
    }

    public function walkIn(Request $request)
    {
        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'service' => ['required', 'string', Rule::exists('services', 'slug')->where('active', true)],
        ]);
        $entry = QueueEntry::join(Service::where('slug', $data['service'])->firstOrFail(), $data['name'] ?? null, null);

        return $this->back('success', "Their number is {$entry->queue_number}.");
    }

    /** Runs an action on a ticket, only for the counter that is serving it. */
    private function act(Request $request, QueueEntry $entry, string $action, string $message)
    {
        $counter = $this->counter($request);

        if (! $counter || $entry->counter_id !== $counter->id) {
            return $this->back('error', "{$entry->queue_number} is not at your counter.");
        }

        return $entry->$action()
            ? $this->back('success', $message)
            : $this->back('error', "{$entry->queue_number} was already finished.");
    }

    private function counter(Request $request): ?Counter
    {
        return Counter::find($request->session()->get('counter_id'));
    }

    private function back(string $type, string $message)
    {
        return redirect()->route('staff')->with($type, $message);
    }

    private function notify(QueueEntry $entry): void
    {
        if (! $entry->email) {
            return;
        }

        // A mail failure must not undo the call.
        try {
            Mail::to($entry->email)->send(new NowServing($entry));
        } catch (\Throwable $e) {
            Log::warning('Could not send the call email', ['entry' => $entry->id, 'error' => $e->getMessage()]);
        }
    }
}
