<?php

namespace Tests\Feature;

use App\Models\Counter;
use App\Models\QueueEntry;
use App\Models\Service;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($this->admin);
    }

    public function test_only_admins_can_open_or_change_settings(): void
    {
        $this->get('/settings')->assertOk();

        $this->actingAs(User::factory()->create());
        $this->get('/settings')->assertForbidden();
        $this->put('/settings', ['business_name' => 'Hacked'])->assertForbidden();
        $this->post('/settings/staff', [])->assertForbidden();
        $this->get('/staff')->assertDontSee('/settings');
    }

    public function test_business_details_can_be_changed_and_the_colour_must_be_a_hex_value(): void
    {
        $this->put('/settings', ['business_name' => 'Demo Repairs', 'accent' => '#0a3d91'])->assertSessionHasNoErrors();
        $this->assertSame('Demo Repairs', Setting::current()->business_name);
        $this->assertFalse(Setting::current()->accepting);
        $this->get('/')->assertSee('#0a3d91', false);

        foreach (['red', '#fff', '#0a3d91;}body{display:none'] as $bad) {
            $this->put('/settings', ['business_name' => 'X', 'accent' => $bad])->assertSessionHasErrors('accent');
        }
    }

    public function test_a_new_service_can_be_called_from_every_counter(): void
    {
        $counter = $this->counter('Counter 1');
        $this->post('/settings/services', ['name' => 'Consultation', 'prefix' => 'c'])->assertSessionHasNoErrors();

        $this->assertSame('C', Service::sole()->prefix);
        $this->assertTrue($counter->services()->exists());
    }

    public function test_prefixes_are_unique_and_one_to_three_letters(): void
    {
        $this->service();
        foreach (['c', 'ABCD', 'A1', ''] as $prefix) {
            $this->post('/settings/services', ['name' => 'Other', 'prefix' => $prefix])->assertSessionHasErrors('prefix');
        }
        $this->put('/settings/services/'.Service::sole()->id, ['name' => 'Check-up', 'prefix' => 'C', 'sort' => 2])->assertSessionHasNoErrors();
        $this->assertSame(['Check-up', false], [Service::sole()->name, Service::sole()->active]);
    }

    public function test_services_and_counters_with_tickets_cannot_be_deleted(): void
    {
        $c = $this->service();
        $counter = $this->counter('Counter 1', $c);
        QueueEntry::join($c, null, null);
        QueueEntry::callNext($counter);

        $this->delete("/settings/services/{$c->id}")->assertSessionHas('error');
        $this->delete("/settings/counters/{$counter->id}")->assertSessionHas('error');
        $this->assertSame([1, 1], [Service::count(), Counter::count()]);

        QueueEntry::query()->delete();
        $this->delete("/settings/counters/{$counter->id}")->assertSessionHas('success');
        $this->delete("/settings/services/{$c->id}")->assertSessionHas('success');
        $this->assertSame([0, 0], [Service::count(), Counter::count()]);
    }

    public function test_counters_can_be_added_and_given_services(): void
    {
        $c = $this->service();
        $p = $this->service('Pharmacy', 'P');
        $this->post('/settings/counters', ['name' => 'Desk A', 'services' => [$c->id, $p->id]])->assertSessionHasNoErrors();
        $counter = Counter::sole();
        $this->assertSame(2, $counter->services()->count());

        $this->put("/settings/counters/{$counter->id}", ['name' => 'Desk A', 'active' => '1', 'services' => [$p->id]]);
        $this->assertSame(['P'], $counter->services()->pluck('prefix')->all());
        $this->post('/settings/counters', ['name' => 'Desk A'])->assertSessionHasErrors('name');
    }

    public function test_settings_warn_about_a_service_no_counter_handles(): void
    {
        $this->service();
        $this->get('/settings')->assertSee('No open counter handles Consultation');
    }

    public function test_staff_can_be_added_and_switched_off(): void
    {
        $this->post('/settings/staff', ['name' => 'Sam', 'email' => 'sam@example.com', 'password' => 'short'])->assertSessionHasErrors('password');
        $this->post('/settings/staff', ['name' => 'Sam', 'email' => 'sam@example.com', 'password' => 'long-enough'])->assertSessionHasNoErrors();
        $sam = User::firstWhere('email', 'sam@example.com');
        $this->assertFalse($sam->is_admin);

        $this->put("/settings/staff/{$sam->id}", ['name' => 'Sam', 'is_admin' => '1'])->assertSessionHas('success');
        $this->assertSame([true, false], [$sam->fresh()->is_admin, $sam->fresh()->active]);
    }

    public function test_the_last_active_admin_is_protected(): void
    {
        User::factory()->create(['is_admin' => true, 'active' => false]);
        $url = "/settings/staff/{$this->admin->id}";

        $this->put($url, ['name' => 'A', 'active' => '1'])->assertSessionHas('error');
        $this->put($url, ['name' => 'A', 'is_admin' => '1'])->assertSessionHas('error');
        $this->assertTrue($this->admin->fresh()->is_admin && $this->admin->fresh()->active);

        User::factory()->create(['is_admin' => true]);
        $this->put($url, ['name' => 'A', 'active' => '1'])->assertSessionHas('success');
        $this->assertFalse($this->admin->fresh()->is_admin);
    }
}
