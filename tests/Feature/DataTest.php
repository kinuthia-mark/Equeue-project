<?php

namespace Tests\Feature;

use App\Models\Counter;
use App\Models\QueueEntry;
use App\Models\Service;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DataTest extends TestCase
{
    use DatabaseMigrations;

    public function test_same_number_is_allowed_on_different_days_only(): void
    {
        $ticket = ['service' => 'c', 'service_number' => 1, 'queue_number' => 'C-001'];
        QueueEntry::create($ticket + ['queue_date' => '2026-01-01']);
        QueueEntry::create($ticket + ['queue_date' => '2026-01-02']);

        $this->expectException(UniqueConstraintViolationException::class);
        QueueEntry::create($ticket + ['queue_date' => '2026-01-02']);
    }

    public function test_name_and_email_can_be_empty(): void
    {
        $ticket = QueueEntry::join($this->service(), null, null);

        $this->assertNull($ticket->fresh()->name);
        $this->assertNull($ticket->fresh()->email);
    }

    public function test_new_install_starts_with_no_services(): void
    {
        $this->assertSame(0, Service::count());
        $this->assertSame(0, Counter::count());
        $this->assertSame('#FFB000', Setting::current()->accent);
        $this->assertTrue(Setting::current()->accepting);
    }

    public function test_existing_install_keeps_its_services_and_staff_become_admins(): void
    {
        $this->artisan('migrate:rollback', ['--step' => 1])->assertSuccessful();
        DB::table('users')->insert(['name' => 'Old', 'email' => 'old@example.com', 'password' => 'x']);
        DB::table('queue_entries')->insert([
            'token' => 'abc', 'name' => 'Jane', 'email' => 'jane@example.com', 'service' => 'passport-renewal',
            'service_number' => 1, 'queue_number' => 'PR-001', 'status' => 'completed',
            'created_at' => '2026-03-04 09:00:00', 'updated_at' => '2026-03-04 09:00:00',
        ]);

        $this->artisan('migrate')->assertSuccessful();

        $this->assertSame(5, Service::count());
        $this->assertSame('Counter 1', Counter::sole()->name);
        $this->assertSame(5, Counter::sole()->services()->count());
        $this->assertTrue(User::sole()->is_admin);
        $this->assertTrue(User::sole()->active);
        $this->assertSame('2026-03-04', QueueEntry::sole()->queue_date);
        $this->assertSame('Passport renewal', QueueEntry::sole()->serviceLabel());
    }

    public function test_first_account_made_from_the_command_line_is_an_admin(): void
    {
        foreach (['a@example.com' => true, 'b@example.com' => false] as $email => $admin) {
            $this->artisan('officer:create', ['email' => $email])
                ->expectsQuestion('Password (min 8 characters)', 'long-enough')->assertSuccessful();
            $this->assertSame($admin, User::firstWhere('email', $email)->is_admin);
        }
        $this->artisan('officer:create', ['email' => 'c@example.com', '--admin' => true])
            ->expectsQuestion('Password (min 8 characters)', 'long-enough')->assertSuccessful();
        $this->assertTrue(User::firstWhere('email', 'c@example.com')->is_admin);
    }

    public function test_accent_text_is_readable_on_light_and_dark_colours(): void
    {
        $this->assertSame('#16150F', (new Setting(['accent' => '#FFB000']))->onAccent());
        $this->assertSame('#FFFFFF', (new Setting(['accent' => '#0A3D91']))->onAccent());
    }
}
