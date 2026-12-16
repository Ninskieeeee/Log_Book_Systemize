<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tests\WithWorkPeriod;

class HoursTest extends TestCase
{
    use RefreshDatabase;
    use WithWorkPeriod;

    public function test_minutes_recalculate_on_edit_goal_change_and_deletion(): void
    {
        $user = User::factory()->create(['required_hours' => 10])->refresh();
        $url = route('attendance.write', [$user, '2026-12-10']);
        $this->flushSession()->actingAs($user)->put($url, ['am_in' => '07:10', 'am_out' => '12:01', 'pm_in' => '13:00', 'pm_out' => '18:32'])->assertSessionHasNoErrors();
        $this->get('/logbook/dashboard')->assertOk()->assertSee('10h 23m')->assertSee('0h 00m')->assertSee('100%');
        $this->put($url, ['am_in' => '08:00', 'am_out' => '12:15', 'pm_status' => 'excuse', 'pm_reason' => str_repeat('word ', 15)])->assertSessionHasNoErrors();
        $this->get('/logbook/dashboard')->assertSee('4h 15m')->assertSee('5h 45m')->assertSee('42.5%')
            ->assertViewHas('summary', fn ($s) => $s['present'] === 1 && $s['away'] === 1 && $s['counts']['excuse'] === 1);
        $profile = $user->only('name', 'email');
        $this->patch('/logbook/account-settings', $profile + ['required_hours' => 0])->assertSessionHasErrors('required_hours');
        $this->patch('/logbook/account-settings', $profile + ['required_hours' => 5])->assertSessionHasNoErrors();
        $this->assertSame(5, $user->fresh()->required_hours);
        $this->get('/logbook/dashboard')->assertSee('85%')->assertSee('0h 45m');
        $this->delete($url);
        $this->get('/logbook/dashboard')->assertSee('No attendance recorded')->assertSee('5h 00m')->assertViewHas('summary', fn ($s) => $s['rendered'] === 0);
    }

    public function test_admin_summary_is_private_and_full_day_leave_counts_once(): void
    {
        $user = User::factory()->create()->refresh();
        $admin = User::factory()->create(['role' => 'admin']);
        $url = route('admin.summary', $user);
        $reason = str_repeat('word ', 15);
        $this->flushSession()->actingAs($user)->put(route('attendance.write', [$user, '2026-12-11']), [
            'am_status' => 'leave', 'pm_status' => 'leave', 'am_reason' => $reason, 'pm_reason' => $reason,
        ])->assertSessionHasNoErrors();
        $this->get($url)->assertForbidden();
        $this->flushSession()->actingAs($admin)->get('/logbook/dashboard')->assertOk()->assertSee($url)->assertDontSee(route('admin.summary', $admin));
        $this->get($url)->assertOk()->assertSee($user->name)->assertSee('Download Excel (.xlsx)')->assertDontSee('Edit required hours')
            ->assertViewHas('summary', fn ($s) => $s['counts']['leave'] === 1 && $s['away'] === 1 && $s['present'] === 0 && $s['rendered'] === 0);
        $this->get(route('admin.summary', $admin))->assertNotFound();
    }

    public function test_my_hours_and_admin_overview_share_the_dashboard_totals(): void
    {
        $person = User::factory()->create()->refresh();
        $this->actingAs($person)->put(route('attendance.write', [$person, '2026-12-08']), ['pm_in' => '13:10', 'pm_out' => '16:45'])->assertSessionHasNoErrors();
        $summary = $this->get(route('dashboard'))->assertSee('3h 35m')->viewData('summary');
        $this->get(route('hours'))->assertOk()->assertViewHas('summary', $summary);
        $this->flushSession()->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('dashboard'))->assertSee('3h 35m')->assertViewHas('totals', fn ($totals) => $totals[$person->id] === $summary);
    }
}
