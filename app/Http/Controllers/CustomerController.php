<?php

namespace App\Http\Controllers;

use App\Models\QueueEntry;
use App\Models\Service;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CustomerController extends Controller
{
    /** How many people ahead the ticket lists before it says "and N more". */
    private const LINE_LENGTH = 5;

    public function showForm()
    {
        // Show how long each line is before someone picks a service.
        $services = Service::open()->each(function (Service $service) {
            $service->waiting = $service->tickets()->today()->where('status', QueueEntry::WAITING)->count();
            $service->estimate = QueueEntry::estimateFor($service->slug, $service->waiting);
        });

        return view('customer.join', ['services' => $services]);
    }

    public function submit(Request $request)
    {
        if (! Setting::current()->accepting) {
            return redirect()->route('home')->with('error', 'We are not taking new tickets right now.');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'service' => ['required', 'string', Rule::exists('services', 'slug')->where('active', true)],
        ]);

        $service = Service::where('slug', $data['service'])->firstOrFail();

        return redirect()->route('status', QueueEntry::join($service, $data['name'], $data['email'] ?? null));
    }

    public function status(QueueEntry $entry)
    {
        $ahead = $entry->peopleAhead();

        return view('customer.ticket', [
            'entry' => $entry,
            'ahead' => $ahead,
            'estimate' => $entry->estimatedWaitMinutes(),
            'serving' => QueueEntry::with('counter')->today()
                ->where('service', $entry->service)
                ->where('status', QueueEntry::IN_SERVICE)
                ->orderBy('id')->get(),
            'line' => $entry->ahead()->limit(self::LINE_LENGTH)->pluck('queue_number'),
            'more' => max(0, $ahead - self::LINE_LENGTH),
        ]);
    }

    /** Lets someone give up their place so the line moves faster for others. */
    public function leave(QueueEntry $entry)
    {
        $left = $entry->leave();

        return redirect()->route('status', $entry)
            ->with($left ? [] : ['error' => 'You can only leave while you are still waiting.']);
    }
}
