<?php

namespace Tests\Feature;

use App\Models\QueueEntry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BoardTest extends TestCase
{
    use RefreshDatabase;

    public function test_newest_call_is_first_and_a_recall_moves_up(): void
    {
        $c = $this->service();
        foreach (range(1, 3) as $ignored) {
            QueueEntry::join($c, null, null);
        }
        $first = QueueEntry::callNext($this->counter('Counter 1', $c));
        $this->travel(1)->minutes();
        QueueEntry::callNext($this->counter('Counter 2', $c));
        $this->get('/board')->assertOk()->assertSeeInOrder(['C-002', 'Counter 2', 'C-001', 'Counter 1', 'Next', 'C-003']);

        $this->travel(1)->minutes();
        $first->recall();
        $this->get('/board')->assertSeeInOrder(['C-001', 'C-002', 'C-003']);
    }

    public function test_only_recent_calls_are_highlighted(): void
    {
        $c = $this->service();
        QueueEntry::join($c, null, null);
        QueueEntry::callNext($this->counter('Counter 1', $c));

        $this->get('/board')->assertSee('is-calling');
        $this->travel(5)->minutes();
        $this->get('/board')->assertSee('C-001')->assertDontSee('is-calling');
    }

    public function test_people_still_being_served_are_never_pushed_off_by_finished_ones(): void
    {
        $c = $this->service();
        QueueEntry::join($c, null, null);
        QueueEntry::callNext($this->counter('Slow', $c));
        $fast = $this->counter('Fast', $c);
        foreach (range(2, 9) as $ignored) {
            $this->travel(1)->minutes();
            QueueEntry::join($c, null, null);
            QueueEntry::callNext($fast)->complete();
        }

        $this->get('/board')->assertSee('C-001')->assertSee('C-009')->assertDontSee('C-004');
    }

    public function test_no_personal_data_missed_people_or_earlier_days(): void
    {
        $c = $this->service();
        $counter = $this->counter('Counter 1', $c);
        QueueEntry::join($c, 'Secret Person', 'secret@example.com');
        QueueEntry::join($c, 'Other Secret', 'other@example.com');
        QueueEntry::callNext($counter)->noShow();
        QueueEntry::callNext($counter);

        $this->get('/board')->assertSee('C-002')->assertDontSee('C-001')
            ->assertDontSee('Secret')->assertDontSee('example.com');

        $this->travel(1)->days();
        $this->get('/board')->assertDontSee('C-002')->assertSee('No one has been called yet');
    }
}
