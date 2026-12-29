<?php

namespace Tests\Feature;

use App\Mail\NowServing;
use App\Models\QueueEntry;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class StaffTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_login_and_cannot_register(): void
    {
        $this->get('/staff')->assertRedirect('/login');
        $this->post('/staff/call-next')->assertRedirect('/login');
        $this->get('/officer')->assertRedirect('/staff');
        $this->get('/register')->assertNotFound();
    }

    public function test_login_works_and_a_wrong_password_is_explained(): void
    {
        $user = User::factory()->create(['password' => 'password']);

        $this->from('/login')->post('/login', ['email' => $user->email, 'password' => 'wrong'])->assertRedirect('/login');
        $this->get('/login')->assertSee('do not match');
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/staff');
        $this->get('/login')->assertRedirect('/staff');
    }

    public function test_deactivated_staff_cannot_log_in_and_lose_an_open_session(): void
    {
        $user = User::factory()->create(['password' => 'password', 'active' => false]);
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');

        $this->actingAs($user)->get('/staff')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_staff_pick_a_counter_before_calling(): void
    {
        $counter = $this->counter('Counter 1', $this->service());
        $off = $this->counter('Counter 2');
        $off->update(['active' => false]);
        $this->actingAs(User::factory()->create());

        $this->get('/staff')->assertOk()->assertSee('Which counter are you at?')->assertDontSee('Counter 2');
        $this->post('/staff/call-next')->assertRedirect('/staff')->assertSessionHas('error');
        $this->post('/staff/counter', ['counter' => $off->id])->assertSessionHasErrors('counter');
        $this->post('/staff/counter', ['counter' => $counter->id])->assertRedirect('/staff');
        $this->get('/staff')->assertSee('Counter 1 is free');
    }

    public function test_call_next_shows_the_person_and_emails_them(): void
    {
        Mail::fake();
        $c = $this->service();
        QueueEntry::join($c, 'Jane Doe', 'jane@example.com');
        $this->staffAt($this->counter('Counter 3', $c));

        $this->post('/staff/call-next')->assertRedirect('/staff')->assertSessionMissing('error');
        $this->get('/staff')->assertSee('C-001')->assertSee('Jane Doe')->assertSee('Call again');
        Mail::assertQueued(NowServing::class, fn ($mail) => $mail->hasTo('jane@example.com') && str_contains($mail->render(), 'Counter 3'));
    }

    public function test_no_email_is_sent_to_people_who_gave_none(): void
    {
        Mail::fake();
        $c = $this->service();
        QueueEntry::join($c, null, null);

        $this->staffAt($this->counter('Counter 1', $c))->post('/staff/call-next');
        Mail::assertNothingOutgoing();
    }

    public function test_a_mail_failure_does_not_undo_the_call(): void
    {
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('smtp down'));
        $c = $this->service();
        $ticket = QueueEntry::join($c, null, 'jane@example.com');

        $this->staffAt($this->counter('Counter 1', $c))->post('/staff/call-next')->assertRedirect('/staff');
        $this->assertSame(QueueEntry::IN_SERVICE, $ticket->fresh()->status);
    }

    public function test_calling_an_empty_line_or_while_busy_is_explained(): void
    {
        $c = $this->service();
        $this->staffAt($this->counter('Counter 1', $c));
        $this->post('/staff/call-next')->assertSessionHas('error', 'No one is waiting for this counter.');

        QueueEntry::join($c, null, null);
        QueueEntry::join($c, null, null);
        $this->post('/staff/call-next');
        $this->post('/staff/call-next')->assertSessionHas('error', 'Finish with C-001 first.');
    }

    public function test_done_recall_and_no_show(): void
    {
        $c = $this->service();
        $this->staffAt($this->counter('Counter 1', $c));
        foreach (['complete' => QueueEntry::COMPLETED, 'no-show' => QueueEntry::NO_SHOW] as $action => $status) {
            $ticket = QueueEntry::join($c, null, null);
            $this->post('/staff/call-next');
            $this->post("/staff/{$ticket->token}/recall")->assertSessionHas('success');
            $this->post("/staff/{$ticket->token}/{$action}")->assertSessionMissing('error');
            $this->assertSame($status, $ticket->fresh()->status);
            $this->post("/staff/{$ticket->token}/{$action}")->assertSessionHas('error');
        }
    }

    public function test_staff_cannot_finish_another_counters_ticket(): void
    {
        $c = $this->service();
        QueueEntry::join($c, null, null);
        $ticket = QueueEntry::callNext($this->counter('Counter 1', $c));

        $this->staffAt($this->counter('Counter 2', $c))->post("/staff/{$ticket->token}/complete")->assertSessionHas('error');
        $this->assertSame(QueueEntry::IN_SERVICE, $ticket->fresh()->status);
    }

    public function test_a_counter_switched_off_while_serving_can_finish_but_not_call(): void
    {
        $c = $this->service();
        $counter = $this->counter('Counter 1', $c);
        $ticket = QueueEntry::join($c, null, null);
        QueueEntry::join($c, null, null);
        QueueEntry::callNext($counter);
        $counter->update(['active' => false]);
        $this->staffAt($counter);

        $this->get('/staff')->assertOk()->assertSee('C-001');
        $this->post("/staff/{$ticket->token}/complete")->assertSessionMissing('error');
        $this->post('/staff/call-next')->assertSessionHas('error');
        $this->get('/staff')->assertSee('No counters are open');
    }

    public function test_walk_ins_can_be_added_even_when_closed_online(): void
    {
        $c = $this->service();
        Setting::current()->update(['accepting' => false]);
        $this->staffAt($this->counter('Counter 1', $c));

        $this->post('/staff/walk-in', ['service' => 'consultation'])->assertSessionHas('success');
        $this->assertSame('C-001', QueueEntry::sole()->queue_number);
        $this->post('/staff/walk-in', ['service' => 'nope'])->assertSessionHasErrors('service');
        $this->get('/staff')->assertSee('Walk-in');
    }
}
