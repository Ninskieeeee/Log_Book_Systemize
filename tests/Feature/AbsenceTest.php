<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use Tests\WithWorkPeriod;

class AbsenceTest extends TestCase
{
    use RefreshDatabase;
    use WithWorkPeriod;

    public function test_reason_limits_and_status_validation(): void
    {
        $owner = User::factory()->create()->refresh();
        $url = route('attendance.write', [$owner, '2026-12-16']);
        $this->flushSession()->actingAs($owner);
        foreach ([0, 14, 501, 15, 500] as $count) {
            $response = $this->put($url, ['am_status' => 'leave', 'am_reason' => str_repeat("Niño's-day, ...\n", $count)]);
            if (in_array($count, [0, 14, 501], true)) {
                $response->assertSessionHasErrors('am_reason');
            } else {
                $response->assertSessionHasNoErrors();
            }
        }
        $this->put($url, ['pm_status' => 'invalid'])->assertSessionHasErrors('pm_status');
        $this->put($url, ['am_status' => 'leave', 'am_reason' => str_repeat('word ', 15), 'pm_status' => 'absent'])->assertSessionHasErrors('pm_reason');
        $this->assertDatabaseCount('audit_logs', 2);
    }

    public function test_reasons_are_shared_but_only_owner_can_change_them(): void
    {
        $owner = User::factory()->create()->refresh();
        $url = route('attendance.write', [$owner, '2026-12-16']);
        $page = '/logbook/records?from=2026-12-16&to=2026-12-16';
        $reason = str_repeat('word ', 15).'<script>alert(1)</script>';
        $data = ['am_status' => 'excuse', 'am_reason' => $reason, 'am_in' => '08:00', 'pm_status' => 'absent', 'pm_reason' => $reason];
        $this->flushSession()->actingAs($owner)->put($url, $data)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('attendance_records', ['am_in' => null, 'pm_status' => 'absent']);
        $html = $this->get($page)->assertOk()->assertSee('Reason (15–500 words)')->assertSee('Enter 15 to 500 words.')->assertSee('>Edit</button>', false)->getContent();
        $this->assertSame(4, substr_count($html, '>–</button>'));
        foreach (['admin', 'user'] as $role) {
            $reader = User::factory()->create(['role' => $role]);
            $this->flushSession()->actingAs($reader)->get($page)->assertOk()->assertSee($reason)->assertDontSee($reason, false)
                ->assertSee('AM · Excuse')->assertSee('PM · Absent')->assertDontSee('>Edit</button>', false);
            $this->put($url, $data)->assertForbidden();
            $this->delete($url)->assertForbidden();
        }
        $this->flushSession()->actingAs($owner)->put($url, ['am_status' => 'present', 'am_reason' => $reason, 'am_in' => '08:00', 'am_out' => '12:00', 'pm_status' => 'leave', 'pm_reason' => $reason])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('attendance_records', ['am_reason' => null, 'am_in' => '08:00', 'pm_status' => 'leave']);
        $this->delete($url)->assertRedirect();
        $this->assertDatabaseCount('attendance_records', 0);
        $this->assertSame($reason, json_decode(DB::table('audit_logs')->where('action', 'deleted')->value('old_values'))->pm_reason);
    }
}
