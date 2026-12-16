<?php

namespace Tests\Feature;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use Tests\WithWorkPeriod;

class LogbookTest extends TestCase
{
    use RefreshDatabase;
    use WithWorkPeriod;

    private User $owner;

    private string $url;

    private array $times = ['am_in' => '07:10', 'am_out' => '12:01', 'pm_in' => '13:00', 'pm_out' => '18:32'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::factory()->create(['name' => 'Maya Cruz'])->refresh();
        $this->url = route('attendance.write', [$this->owner, '2026-12-16']);
    }

    public function test_owner_can_save_replace_and_delete_with_audit_history(): void
    {
        $this->flushSession()->actingAs($this->owner)->put($this->url, $this->times)->assertSessionHasNoErrors();
        $this->get('/logbook/records?from=2026-12-16&to=2026-12-16')->assertOk()->assertSee('Are you sure you want to save these changes?')->assertSee('Yes, Save')->assertSeeInOrder(['Maya Cruz', 'Add / Edit Time', '7:10', '12:01', '1:00', '6:32']);
        $this->put($this->url, ['pm_in' => '13:10', 'pm_out' => '17:00'])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('attendance_records', 1);
        $this->assertDatabaseHas('attendance_records', ['am_in' => null, 'pm_in' => '13:10']);
        $this->delete($this->url)->assertRedirect();
        $this->assertDatabaseCount('attendance_records', 0);
        $logs = DB::table('audit_logs')->orderBy('id')->get();
        $this->assertSame(['created', 'updated', 'deleted'], $logs->pluck('action')->all());
        $this->assertSame('07:10', json_decode($logs[1]->old_values)->am_in);
        $this->assertSame('13:10', json_decode($logs[1]->new_values)->pm_in);
        $this->assertSame($this->owner->id, $logs[2]->actor_id);
    }

    public function test_owner_sees_time_entry_indicator_until_a_work_pair_is_recorded(): void
    {
        $this->travelTo(Carbon::parse('2026-12-16 09:00:00'));
        $this->flushSession()->actingAs($this->owner);
        $page = '/logbook/records?from=2026-12-16&to=2026-12-16';
        $this->get($page)->assertOk()->assertSee('Time entry needed');

        $this->put($this->url, ['am_in' => '07:10', 'am_out' => '12:00'])->assertSessionHasNoErrors();
        $this->get($page)->assertDontSee('Time entry needed');
        $this->get('/logbook/records?from=2026-12-17&to=2026-12-17')->assertDontSee('Time entry needed');
    }

    public function test_afternoon_fields_use_native_time_inputs_and_save_selected_times(): void
    {
        $this->flushSession()->actingAs($this->owner);
        $page = '/logbook/records?from=2026-12-16&to=2026-12-16';
        $this->get($page)
            ->assertSee('type="time" name="am_in"', false)
            ->assertSee('type="time" name="pm_in"', false)
            ->assertDontSee('pm_in_period')
            ->assertDontSee('pm_clock');
        $this->put($this->url, ['pm_in' => '13:05', 'pm_out' => '17:30'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('attendance_records', ['pm_in' => '13:05', 'pm_out' => '17:30']);
        $this->get($page)
            ->assertSee('name="pm_in" :disabled="away" value="13:05"', false)
            ->assertSee('name="pm_out" :disabled="away" value="17:30"', false);
        $this->put($this->url, ['pm_in' => '11:15', 'pm_out' => '11:30'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('attendance_records', ['pm_in' => '11:15', 'pm_out' => '11:30']);
    }

    public function test_other_users_and_admin_can_read_but_never_write(): void
    {
        $this->flushSession()->actingAs($this->owner)->put($this->url, $this->times);
        foreach (['user', 'admin'] as $role) {
            $actor = User::factory()->create(['role' => $role]);
            $redirect = $this->flushSession()->actingAs($actor)->post(route('logbook.filter'), [
                'name' => 'Maya', 'from' => '2026-12-16', 'to' => '2026-12-16',
            ])->assertRedirect();
            $this->assertStringNotContainsString('Maya', $redirect->headers->get('Location'));
            $page = $this->get($redirect->headers->get('Location'));
            $page->assertOk()->assertSee('7:10')->assertDontSee('Add / Edit Time');
            $this->put($this->url, $this->times)->assertForbidden();
            $this->delete($this->url)->assertForbidden();
            $this->put(route('attendance.write', [$this->owner, '2026-12-17']), $this->times)->assertForbidden();
            if ($role === 'admin') {
                $this->put(route('attendance.write', [$actor, '2026-12-16']), $this->times)->assertForbidden();
            }
        }
        $this->assertDatabaseCount('audit_logs', 1);
    }

    public function test_incomplete_or_unordered_entries_fail_and_dialog_reopens(): void
    {
        $this->flushSession()->actingAs($this->owner)->from('/logbook/records?from=2026-12-16&to=2026-12-16');
        foreach ([[], ['am_in' => '08:00'], ['pm_out' => '17:00'], ['am_out' => '07:10'] + $this->times, ['pm_in' => '12:01'] + $this->times, ['pm_out' => '12:59'] + $this->times, ['user_id' => 5] + $this->times] as $data) {
            $this->put($this->url, ['date' => '2026-12-16'] + $data)->assertSessionHasErrors();
        }
        $this->get('/logbook/records?from=2026-12-16&to=2026-12-16')->assertOk()->assertSee('x-init=', false);
        $this->assertDatabaseCount('attendance_records', 0);
    }

    public function test_pagination_keeps_groups_together(): void
    {
        User::factory()->create(['name' => 'Sam Reyes']);
        $this->flushSession()->actingAs($this->owner)->get('/logbook/records?from=2026-12-01&to=2026-12-08&page=2')
            ->assertOk()->assertSeeInOrder(['12/01/2026', 'Maya Cruz', 'Sam Reyes'])->assertDontSee('12/02/2026');
    }
}
