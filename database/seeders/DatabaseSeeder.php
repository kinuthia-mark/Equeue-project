<?php

namespace Database\Seeders;

use App\Models\Counter;
use App\Models\QueueEntry;
use App\Models\Service;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Made-up businesses: services as name => ticket letters, then counters. */
    private const BUSINESSES = [
        'clinic' => ['Demo Clinic', ['Consultation' => 'C', 'Pharmacy' => 'P', 'Lab tests' => 'L'], 'Counter'],
        'repairs' => ['Demo Repairs', ['Drop off' => 'D', 'Pick up' => 'P', 'Quotes' => 'Q'], 'Desk'],
    ];

    private const NAMES = [
        'Wanjiku Kamau', 'Brian Otieno', 'Achieng Odhiambo', 'Kevin Mutua', 'Faith Chebet',
        'Dennis Kiprop', 'Mercy Njeri', 'Hassan Abdi', 'Grace Wambui', 'Peter Mwangi',
    ];

    public function run(): void
    {
        // Demo data is for local development only, never production, and
        // never added to an install that has been set up.
        if (! app()->environment('local') || Service::exists()) {
            return;
        }

        foreach (['staff@example.com' => ['Demo Admin', true], 'counter@example.com' => ['Demo Staff', false]] as $email => [$name, $admin]) {
            User::updateOrCreate(['email' => $email], ['name' => $name, 'password' => 'password', 'is_admin' => $admin]);
        }

        [$business, $services, $place] = self::BUSINESSES[config('equeue.demo_business')] ?? self::BUSINESSES['clinic'];
        Setting::current()->update(['business_name' => $business]);

        $services = collect($services)->map(fn ($prefix, $name) => Service::create([
            'name' => $name, 'slug' => str($name)->slug(), 'prefix' => $prefix,
        ]))->values();

        // The first two counters share the busiest service.
        $counters = collect([[0], [0, 1], [2]])->map(function (array $handles, int $i) use ($services, $place) {
            $counter = Counter::create(['name' => $place.' '.($i + 1)]);
            $counter->services()->attach($services->only($handles)->pluck('id'));

            return $counter;
        });

        $this->seedDay($services, $counters);
    }

    /** People served earlier, one at each counter now, and a short line. */
    private function seedDay($services, $counters): void
    {
        $join = function (Service $service, int $minutesAgo) {
            $name = self::NAMES[array_rand(self::NAMES)];
            $email = str($name)->lower()->replace(' ', '.').'@example.com';
            $entry = QueueEntry::join($service, $name, $email);
            $entry->timestamps = false;
            $entry->forceFill(['created_at' => now()->subMinutes($minutesAgo)])->save();

            return $entry;
        };

        foreach ([$services[0], $services[1], $services[2], $services[0], $services[1], $services[0]] as $i => $service) {
            $called = now()->subMinutes(70 - $i * 9);
            $join($service, 90 - $i * 9)->update([
                'status' => QueueEntry::COMPLETED,
                'counter_id' => $service->counters()->first()->id,
                'called_at' => $called,
                'last_called_at' => $called,
                'completed_at' => $called->copy()->addMinutes(rand(4, 9)),
            ]);
        }

        foreach ([0, 1, 2, 0, 0, 1, 2, 0] as $i => $service) {
            $join($services[$service], 26 - $i * 3);
        }

        foreach ($counters as $i => $counter) {
            $called = now()->subMinutes(5 - $i * 2);
            QueueEntry::callNext($counter)?->update(['called_at' => $called, 'last_called_at' => $called]);
        }
    }
}
