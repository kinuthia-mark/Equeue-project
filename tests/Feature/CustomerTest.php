<?php

namespace Tests\Feature;

use App\Models\QueueEntry;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerTest extends TestCase
{
    use RefreshDatabase;

    private function submit(array $data = [])
    {
        return $this->post('/submit', $data + ['name' => 'Jane Doe', 'service' => 'consultation']);
    }

    public function test_join_page_shows_the_business_and_how_long_each_line_is(): void
    {
        Setting::current()->update(['business_name' => 'Demo Clinic']);
        $c = $this->service();
        $this->service('Closed', 'X', ['active' => false]);
        QueueEntry::join($c, null, null);
        QueueEntry::join($c, null, null);

        $this->get('/')->assertOk()->assertSee('Demo Clinic')->assertSee('2 waiting')->assertDontSee('Closed');
    }

    public function test_joining_without_an_email_leads_to_a_ticket_with_a_private_link(): void
    {
        $this->service();
        $response = $this->submit();

        $ticket = QueueEntry::sole();
        $response->assertRedirect(route('status', $ticket));
        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', $ticket->token);
        $this->get(route('status', $ticket))->assertOk()->assertSee('C-001');
        $this->get('/status/1')->assertNotFound();
    }

    public function test_bad_input_and_switched_off_services_are_refused(): void
    {
        $this->service('Closed', 'X', ['active' => false]);

        $this->submit(['name' => '', 'email' => 'nope', 'service' => 'made-up'])->assertSessionHasErrors(['name', 'email', 'service']);
        $this->submit(['service' => 'closed'])->assertSessionHasErrors('service');
        $this->submit(['service' => ['consultation']])->assertSessionHasErrors('service');
        $this->assertDatabaseCount('queue_entries', 0);
    }

    public function test_nobody_can_join_while_the_business_is_closed(): void
    {
        $this->service();
        Setting::current()->update(['accepting' => false]);

        $this->get('/')->assertOk()->assertSee('not taking new tickets')->assertDontSee('<form', false);
        $this->submit()->assertSessionHas('error');
        $this->assertDatabaseCount('queue_entries', 0);
    }

    public function test_join_page_explains_when_nothing_is_set_up(): void
    {
        $this->get('/')->assertOk()->assertSee('not taking new tickets')->assertDontSee('<form', false);
    }

    public function test_waiting_ticket_shows_the_line_without_names(): void
    {
        $c = $this->service();
        $counter = $this->counter('Counter 3', $c);
        foreach (['Ann Secret', 'Bob Secret', 'Cat Secret'] as $name) {
            $ticket = QueueEntry::join($c, $name, 'someone@example.com');
        }
        QueueEntry::callNext($counter);

        $this->get(route('status', $ticket))->assertOk()
            ->assertSee('1 person ahead of you')
            ->assertSeeInOrder(['C-001', 'At Counter 3', 'C-002', 'Next', 'C-003', 'You'])
            ->assertDontSee('Ann')->assertDontSee('Bob');
    }

    public function test_long_lines_are_shortened(): void
    {
        $c = $this->service();
        foreach (range(1, 9) as $ignored) {
            $ticket = QueueEntry::join($c, null, null);
        }

        $this->get(route('status', $ticket))->assertSee('8 people ahead of you')->assertSee('3 more people')->assertDontSee('C-007');
    }

    public function test_called_ticket_names_the_counter(): void
    {
        $c = $this->service();
        $ticket = QueueEntry::join($c, null, null);
        QueueEntry::callNext($this->counter('Counter 3', $c));

        $this->get(route('status', $ticket))->assertSee('Go to')->assertSee('Counter 3')->assertDontSee('Leave the queue');
    }

    public function test_ticket_opened_the_next_day_offers_a_new_one(): void
    {
        $ticket = QueueEntry::join($this->service(), null, null);
        $this->travel(1)->days();

        $this->get(route('status', $ticket))->assertOk()->assertSee('earlier day')->assertSee('Get a new ticket')->assertDontSee('ahead of you');
    }

    public function test_leaving_works_only_while_waiting(): void
    {
        $c = $this->service();
        $ticket = QueueEntry::join($c, null, null);
        $this->post(route('status.leave', $ticket))->assertRedirect(route('status', $ticket));
        $this->assertSame(QueueEntry::CANCELLED, $ticket->fresh()->status);
        $this->get(route('status', $ticket))->assertSee('You left the queue');

        $this->post(route('status.leave', $ticket))->assertSessionHas('error');
    }

    public function test_missed_and_served_tickets_say_so(): void
    {
        $c = $this->service();
        $counter = $this->counter('Counter 1', $c);
        $a = QueueEntry::join($c, null, null);
        $b = QueueEntry::join($c, null, null);
        QueueEntry::callNext($counter)->noShow();
        QueueEntry::callNext($counter)->complete();

        $this->get(route('status', $a))->assertSee('You missed your turn');
        $this->get(route('status', $b))->assertSee('been served');
    }
}
