<?php

namespace Tests;

use App\Models\Counter;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function service(string $name = 'Consultation', string $prefix = 'C', array $extra = []): Service
    {
        return Service::create(['name' => $name, 'slug' => strtolower($name), 'prefix' => $prefix] + $extra);
    }

    protected function counter(string $name, Service ...$services): Counter
    {
        $counter = Counter::create(['name' => $name]);
        $counter->services()->attach(array_column($services, 'id'));

        return $counter;
    }

    /** Signs in a staff member who has already picked a counter. */
    protected function staffAt(Counter $counter, array $user = []): static
    {
        return $this->actingAs(User::factory()->create($user))->withSession(['counter_id' => $counter->id]);
    }
}
