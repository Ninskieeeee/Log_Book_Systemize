<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\CalendarAdjustment;
use App\Models\User;
use App\Services\HoursCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;
use Tests\WithWorkPeriod;

class CalendarTest extends TestCase
{
    use RefreshDatabase;
    use WithWorkPeriod;

    private User $admin;

    private User $owner;

    private string $url;

    private array $event = ['date' => '2026-12-16', 'type' => 'holiday', 'title' => 'City Day', 'applies_to' => 'whole_day'];

    private array $times = ['am_in' => '08:00', 'am_out' => '12:00', 'pm_in' => '13:00', 'pm_out' => '17:00'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->owner = User::factory()->create()->refresh();
        $this->url = route('attendance.write', [$this->owner, '2026-12-16']);
    }

    private function change(array $data, string $method = 'POST', string $suffix = '', int $affected = 0, string $decision = 'exclude'): void
    {
        $url = '/logbook/admin/calendar-adjustments'.$suffix;
        $preview = $this->flushSession()->actingAs($this->admin)->json($method, $url, $data)->assertOk()->assertJsonPath('affected', $affected);
        $this->json($method, $url, $data + ['confirmation' => $preview->json('confirmation'), 'decision' => $decision])->assertOk()->assertJsonPath('saved', true);
    }

    public function test_only_admin_can_manage_calendar_and_filter_range(): void
    {
        $this->change($this->event + ['end_date' => '2026-12-17']);
        $this->assertDatabaseCount('calendar_adjustments', 2);
        $this->get('/logbook/admin/calendar-adjustments?search=City&month=2026-12&type=holiday')->assertOk()->assertSee('City Day');
        $id = CalendarAdjustment::first()->id;
        $this->flushSession()->actingAs($this->owner)->get('/logbook/admin/calendar-adjustments')->assertForbidden();
        $this->post('/logbook/admin/calendar-adjustments', $this->event)->assertForbidden();
        $this->patch('/logbook/admin/calendar-adjustments/'.$id, $this->event)->assertForbidden();
        $this->delete('/logbook/admin/calendar-adjustments/'.$id)->assertForbidden();
        $this->put('/logbook/admin/calendar-adjustments/weekdays')->assertForbidden();
        $this->change(['title' => 'Closed'] + $this->event, 'PATCH', '/'.$id);
        $this->change([], 'DELETE', '/'.$id);
        $this->assertDatabaseCount('calendar_adjustments', 1);
        $this->assertDatabaseCount('audit_logs', 4);
    }

    public function test_seeded_national_holidays_block_whole_days_and_are_idempotent(): void
    {
        $this->seed();
        $this->seed();

        $this->assertDatabaseCount('calendar_adjustments', 40);
        $this->assertDatabaseHas('calendar_adjustments', [
            'date' => '2026-12-25',
            'type' => 'holiday',
            'title' => 'Christmas Day',
            'applies_to' => 'whole_day',
            'allow_voluntary_work' => false,
        ]);
        $this->assertDatabaseHas('calendar_adjustments', [
            'date' => '2027-03-10',
            'title' => 'Eid al-Fitr (tentative date)',
        ]);

        $holiday = route('attendance.write', [$this->owner, '2026-12-25']);
        $this->flushSession()->actingAs($this->owner)->put($holiday, $this->times)->assertSessionHasErrors('date');
        $this->get('/logbook/records?from=2026-12-25&to=2026-12-25')
            ->assertOk()->assertSee('HOLIDAY – Christmas Day')->assertDontSee('Add / Edit Time');
    }

    public function test_whole_day_and_weekend_block_entries_and_voluntary_work_counts(): void
    {
        $this->change($this->event);
        $this->flushSession()->actingAs($this->owner)->put($this->url, $this->times)->assertSessionHasErrors('date');
        $this->get('/logbook/records?from=2026-12-16&to=2026-12-16')->assertOk()->assertSee('HOLIDAY – City Day')->assertDontSee('Add / Edit Time');
        $sat = route('attendance.write', [$this->owner, '2026-12-19']);
        $this->put($sat, $this->times)->assertSessionHasErrors('date');
        $this->change(['date' => '2026-12-19', 'type' => 'special_event', 'allow_voluntary_work' => true] + $this->event);
        $this->flushSession()->actingAs($this->owner)->put($sat, $this->times)->assertSessionHasNoErrors();
        $this->assertSame(480, app(HoursCalculator::class)->daily(AttendanceRecord::sole()));
        $this->change(['weekdays' => [7]], 'PUT', '/weekdays');
        $this->assertSame([], app(HoursCalculator::class)->calendar->blocked('2026-12-26'));
    }

    public function test_half_closure_preserves_history_and_admin_can_count_existing_hours(): void
    {
        $this->flushSession()->actingAs($this->owner)->put($this->url, $this->times);
        $data = ['applies_to' => 'am_only'] + $this->event;
        $this->change($data, 'POST', '', 1);
        $this->flushSession()->actingAs($this->owner)->put($this->url, $this->times)->assertSessionHasErrors('date');
        $this->put($this->url, ['pm_in' => '13:00', 'pm_out' => '16:00'])->assertSessionHasNoErrors();
        $this->assertSame('08:00', AttendanceRecord::sole()->times()['am_in']);
        $this->assertSame(180, app(HoursCalculator::class)->daily(AttendanceRecord::sole()));
        $this->get('/logbook/records?from=2026-12-16&to=2026-12-16')->assertSee('Logged on non-working day')->assertDontSee('name="am_in"', false)->assertSee('name="pm_in"', false);
        $this->change($data, 'PATCH', '/'.CalendarAdjustment::sole()->id, 1, 'count');
        $this->assertSame(420, app(HoursCalculator::class)->daily(AttendanceRecord::sole()));
        $this->flushSession()->actingAs($this->owner)->delete($this->url);
        $this->assertSame(240, app(HoursCalculator::class)->daily(AttendanceRecord::sole()));
    }

    public function test_closed_absence_is_ignored_and_all_exports_show_the_calendar(): void
    {
        $this->flushSession()->actingAs($this->owner)->put($this->url, ['pm_status' => 'absent', 'pm_reason' => str_repeat('word ', 15), 'am_in' => '07:00', 'am_out' => '12:00']);
        $this->change($this->event, 'POST', '', 1);
        $this->flushSession()->actingAs($this->owner)->get('/logbook/dashboard')->assertOk()->assertViewHas('summary', fn ($s) => $s['away'] === 0 && $s['rendered'] === 0 && $s['closed'] >= 1);
        $data = ['from' => '2026-12-16', 'to' => '2026-12-16', 'scope' => 'mine'];
        $file = $this->post('/logbook/records/export', $data + ['format' => 'xlsx'])->assertDownload();
        $book = IOFactory::load($file->getFile()->getPathname());
        $this->assertStringContainsString('City Day', $book->getSheet(0)->getCell('A3')->getValue());
        $this->assertSame('0h 00m', $book->getSheetByName('Hours Summary')->getCell('B2')->getValue());
        $this->assertSame('City Day', $book->getSheetByName('Holidays - Non-working days')->getCell('C2')->getValue());
        $file = $this->post('/logbook/records/export', $data + ['format' => 'docx'])->assertDownload();
        $zip = new \ZipArchive;
        $zip->open($file->getFile()->getPathname());
        $this->assertStringContainsString('HOLIDAY – City Day', $zip->getFromName('word/document.xml'));
        $zip->close();
        $this->assertStringContainsString('/Count 4', $this->post('/logbook/records/export', $data + ['format' => 'pdf'])->assertDownload()->getContent());
    }

    public function test_stale_confirmation_rechecks_new_entries_and_weekday_closures(): void
    {
        $url = '/logbook/admin/calendar-adjustments';
        $token = $this->flushSession()->actingAs($this->admin)->postJson($url, $this->event)->assertJsonPath('affected', 0)->json('confirmation');
        $this->flushSession()->actingAs($this->owner)->put($this->url, $this->times)->assertSessionHasNoErrors();
        $this->flushSession()->actingAs($this->admin)->postJson($url, $this->event + ['confirmation' => $token])->assertJsonPath('affected', 1);
        $this->assertDatabaseCount('calendar_adjustments', 0);
        $this->change(['weekdays' => [3, 6, 7]], 'PUT', '/weekdays', 1);
        $this->assertSame(0, app(HoursCalculator::class)->daily(AttendanceRecord::sole()));
        $this->change(['weekdays' => [6, 7]], 'PUT', '/weekdays');
        $this->assertSame(480, app(HoursCalculator::class)->daily(AttendanceRecord::sole()));
    }

    public function test_partial_weekend_override_and_range_conflicts(): void
    {
        $data = ['date' => '2026-12-19', 'type' => 'special_event', 'applies_to' => 'pm_only', 'allow_voluntary_work' => true] + $this->event;
        $this->change($data);
        $this->postJson('/logbook/admin/calendar-adjustments', ['date' => '2026-12-18', 'end_date' => '2026-12-19'] + $this->event)->assertJsonValidationErrors('date');
        $this->assertDatabaseCount('calendar_adjustments', 1);
        $url = route('attendance.write', [$this->owner, '2026-12-19']);
        $this->flushSession()->actingAs($this->owner)->put($url, ['pm_in' => '13:00', 'pm_out' => '15:00'])->assertSessionHasNoErrors();
        $this->put($url, $this->times)->assertSessionHasErrors('date');
        $this->assertSame(120, app(HoursCalculator::class)->daily(AttendanceRecord::sole()));
        $this->change([], 'DELETE', '/'.CalendarAdjustment::sole()->id, 1);
        $this->assertSame(0, app(HoursCalculator::class)->daily(AttendanceRecord::sole()));
    }

    public function test_pm_closure_blocks_afternoon_only(): void
    {
        $this->change(['applies_to' => 'pm_only', 'type' => 'suspension'] + $this->event);
        $this->flushSession()->actingAs($this->owner)->putJson($this->url, $this->times)->assertJsonValidationErrors('date');
        $this->put($this->url, ['am_in' => '07:30', 'am_out' => '11:30'])->assertSessionHasNoErrors();
        $this->get(route('logbook', ['from' => '2026-12-16', 'to' => '2026-12-16']))->assertSee('SUSPENSION – City Day')
            ->assertSee('name="am_in"', false)->assertDontSee('name="pm_in"', false);
        $this->assertSame(240, app(HoursCalculator::class)->daily(AttendanceRecord::sole()));
    }
}
