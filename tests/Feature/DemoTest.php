<?php

namespace Tests\Feature;

use App\Models\QueueEntry;
use App\Models\Service;
use App\Models\Setting;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class DemoTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith(['clinic', 'Demo Clinic'])]
    #[TestWith(['repairs', 'Demo Repairs'])]
    public function test_demo_fills_a_working_day_once(string $business, string $name): void
    {
        $this->app['env'] = 'local';
        config(['equeue.demo_business' => $business]);
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame($name, Setting::current()->business_name);
        $this->assertSame(3, Service::count());
        $this->assertSame(14, QueueEntry::count());
        $this->assertSame(3, QueueEntry::where('status', QueueEntry::IN_SERVICE)->count());
    }

    public function test_demo_accounts_are_never_made_outside_local(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('users', 0);
    }
}
