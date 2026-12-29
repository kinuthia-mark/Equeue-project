<?php

namespace Tests\Feature;

use App\Models\QueueEntry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ForgetCustomersTest extends TestCase
{
    use RefreshDatabase;

    public function test_old_names_and_emails_are_cleared_and_timings_kept(): void
    {
        $c = $this->service();
        $old = QueueEntry::join($c, 'Old Customer', 'old@example.com');
        QueueEntry::callNext($this->counter('Counter 1', $c))->complete();
        $this->travel(1)->days();
        $recent = QueueEntry::join($c, 'Recent Customer', 'recent@example.com');

        $this->travel(30)->days();
        $this->artisan('equeue:forget-customers')->assertSuccessful();

        $old->refresh();
        $this->assertNull($old->name);
        $this->assertNull($old->email);
        $this->assertNotNull($old->completed_at);
        $this->assertSame('Recent Customer', $recent->fresh()->name);
    }

    public function test_it_runs_every_day(): void
    {
        $this->artisan('schedule:list')->expectsOutputToContain('equeue:forget-customers')->assertSuccessful();
    }
}
