<?php

namespace Tests\Feature;

use App\Models\QueueEntry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QueueRulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_numbers_are_sequential_per_service_and_restart_each_day(): void
    {
        $c = $this->service();
        $p = $this->service('Pharmacy', 'P');
        $numbers = fn () => QueueEntry::today()->orderBy('id')->pluck('queue_number')->all();

        foreach ([$c, $c, $p] as $service) {
            QueueEntry::join($service, null, null);
        }
        $this->assertSame(['C-001', 'C-002', 'P-001'], $numbers());

        $this->travel(1)->days();
        QueueEntry::join($c, null, null);
        $this->assertSame(['C-001'], $numbers());
    }

    public function test_a_prefix_moved_to_another_service_does_not_clash(): void
    {
        $old = $this->service();
        QueueEntry::join($old, null, null);
        $old->update(['prefix' => 'X']);

        $this->assertSame('C-002', QueueEntry::join($this->service('Cleaning', 'C'), null, null)->queue_number);
    }

    public function test_a_counter_calls_the_oldest_person_among_its_own_services(): void
    {
        $c = $this->service();
        $p = $this->service('Pharmacy', 'P');
        $counter = $this->counter('Counter 1', $p);
        QueueEntry::join($c, null, null);
        $first = QueueEntry::join($p, null, null);
        QueueEntry::join($p, null, null);

        $called = QueueEntry::callNext($counter);

        $this->assertTrue($first->is($called));
        $this->assertSame('Counter 1', $called->counter->name);
        $this->assertSame(QueueEntry::IN_SERVICE, $called->status);
        $this->assertNotNull($called->called_at);
    }

    public function test_a_busy_or_inactive_counter_cannot_call(): void
    {
        $c = $this->service();
        $counter = $this->counter('Counter 1', $c);
        $off = $this->counter('Counter 2', $c);
        $off->update(['active' => false]);
        QueueEntry::join($c, null, null);
        QueueEntry::join($c, null, null);

        $this->assertNull(QueueEntry::callNext($off));
        $this->assertNotNull(QueueEntry::callNext($counter));
        $this->assertNull(QueueEntry::callNext($counter));
    }

    public function test_two_counters_never_get_the_same_person(): void
    {
        $c = $this->service();
        QueueEntry::join($c, null, null);
        QueueEntry::join($c, null, null);

        $a = QueueEntry::callNext($this->counter('Counter 1', $c));
        $b = QueueEntry::callNext($this->counter('Counter 2', $c));

        $this->assertSame(['C-001', 'C-002'], [$a->queue_number, $b->queue_number]);
    }

    public function test_people_already_waiting_for_a_switched_off_service_can_be_called(): void
    {
        $c = $this->service();
        QueueEntry::join($c, null, null);
        $c->update(['active' => false]);

        $this->assertNotNull(QueueEntry::callNext($this->counter('Counter 1', $c)));
    }

    public function test_yesterdays_tickets_are_not_called_and_do_not_block_a_counter(): void
    {
        $c = $this->service();
        $counter = $this->counter('Counter 1', $c);
        QueueEntry::join($c, null, null);
        QueueEntry::join($c, null, null);
        QueueEntry::callNext($counter);

        $this->travel(1)->days();
        $this->assertNull(QueueEntry::callNext($counter));
        $today = QueueEntry::join($c, null, null);
        $this->assertTrue($today->is(QueueEntry::callNext($counter)));
    }

    public function test_recall_keeps_the_first_call_time(): void
    {
        $c = $this->service();
        QueueEntry::join($c, null, null);
        $ticket = QueueEntry::callNext($this->counter('Counter 1', $c));
        $first = $ticket->called_at;

        $this->travel(2)->minutes();
        $this->assertTrue($ticket->recall());

        $this->assertEquals($first, $ticket->called_at);
        $this->assertTrue($ticket->last_called_at->gt($first));
    }

    public function test_finishing_twice_from_an_old_page_changes_nothing(): void
    {
        $c = $this->service();
        QueueEntry::join($c, null, null);
        $ticket = QueueEntry::callNext($this->counter('Counter 1', $c));
        $stale = $ticket->fresh();

        $this->assertTrue($ticket->complete());
        $this->assertFalse($stale->noShow());
        $this->assertFalse($stale->fresh()->complete());
        $this->assertFalse($stale->fresh()->recall());
        $this->assertSame(QueueEntry::COMPLETED, $ticket->fresh()->status);
    }

    public function test_only_waiting_people_can_leave(): void
    {
        $c = $this->service();
        $ticket = QueueEntry::join($c, null, null);
        $behind = QueueEntry::join($c, null, null);
        $this->assertSame(1, $behind->peopleAhead());

        $this->assertTrue($ticket->leave());
        $this->assertSame(0, $behind->peopleAhead());

        $called = QueueEntry::callNext($this->counter('Counter 1', $c));
        $this->assertTrue($behind->is($called));
        $this->assertFalse($called->leave());
    }

    public function test_average_uses_served_people_and_ignores_no_shows_and_other_services(): void
    {
        $c = $this->service();
        $p = $this->service('Pharmacy', 'P');
        $counter = $this->counter('Counter 1', $c, $p);
        config(['equeue.default_service_minutes' => 7]);
        $this->assertSame(7.0, QueueEntry::averageServiceMinutes('consultation'));

        foreach ([[$c, 4, 'complete'], [$c, 8, 'complete'], [$c, 60, 'noShow'], [$p, 50, 'complete']] as [$service, $minutes, $end]) {
            QueueEntry::join($service, null, null);
            $ticket = QueueEntry::callNext($counter);
            $this->travel($minutes)->minutes();
            $ticket->$end();
        }

        $this->assertSame(6.0, QueueEntry::averageServiceMinutes('consultation'));
    }

    public function test_estimate_is_shared_between_the_counters_that_can_help(): void
    {
        config(['equeue.default_service_minutes' => 5]);
        $c = $this->service();
        $counter = $this->counter('Counter 1', $c);
        foreach (range(1, 4) as $ignored) {
            $me = QueueEntry::join($c, null, null);
        }
        $serving = QueueEntry::callNext($counter);

        // 2 ahead and 1 at the counter, 5 minutes each.
        $this->assertSame(15, $me->estimatedWaitMinutes());
        $this->assertNull($serving->estimatedWaitMinutes());

        $this->counter('Counter 2', $c);
        $this->assertSame(8, $me->estimatedWaitMinutes());
    }
}
