<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\CalendarAdjustment;
use App\Models\Setting;
use App\Models\User;
use App\Services\WorkPeriodService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class WorkPeriodTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $user;

    private array $times = ['am_in' => '08:00', 'am_out' => '12:00'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2026, 12, 16)->startOfDay());
        $this->seed();
        $this->admin = User::sole();
        $this->user = User::factory()->create()->refresh();
    }

    private function setPeriod(?string $start, ?string $end, ?User $user = null, int $affected = 0, string $decision = 'exclude'): void
    {
        $url = $user ? route('period.user', $user) : route('period.update');
        $payload = ['start_date' => $start, 'end_date' => $end];
        $preview = $this->flushSession()->actingAs($this->admin)->putJson($url, $payload)->assertOk()->assertJsonPath('affected', $affected);
        $this->putJson($url, $payload + ['confirmation' => $preview->json('confirmation'), 'decision' => $decision])->assertOk()->assertJsonPath('saved', true);
    }

    private function entry(string $date): string
    {
        return route('attendance.write', [$this->user, $date]);
    }

    public function test_seed_and_access_without_start(): void
    {
        $this->assertNull(Setting::sole()->logbook_start_date);
        $this->assertNull(app(WorkPeriodService::class)->effectiveStart($this->user));
        $this->flushSession()->actingAs($this->admin)->get(route('period.edit'))->assertOk()->assertSee('Global Start Date');
        $this->flushSession()->actingAs($this->user)->get('/logbook/records')->assertOk()->assertSee(WorkPeriodService::NOTICE)->assertDontSee('Add / Edit Time');
        $this->get(route('period.edit'))->assertForbidden();
        $this->put(route('period.update'))->assertForbidden();
        $this->put(route('period.user', $this->user))->assertForbidden();
        $this->putJson($this->entry('2026-12-16'), ['am_status' => 'leave'])->assertJsonValidationErrors('date')->assertJsonMissingValidationErrors('am_reason');
        $this->assertDatabaseCount('attendance_records', 0);
    }

    public function test_override_is_independent_and_bounds_are_inclusive(): void
    {
        $this->setPeriod('2026-12-14', '2026-12-18');
        $this->setPeriod('2026-12-16', null, $this->user);
        $this->get('/logbook/records?from=2026-12-14&to=2026-12-14')->assertOk()->assertSee('Not started');
        $this->flushSession()->actingAs($this->user->refresh())->get('/logbook/records?from=2026-12-01&to=2026-12-31')->assertOk()
            ->assertSee('min="2026-12-16"', false)->assertSee('max="2026-12-18"', false)->assertDontSee('12/15/2026')->assertDontSee('12/19/2026');
        foreach (['2026-12-15' => 'before your start date', '2026-12-21' => 'after your end date'] as $day => $message) {
            $this->putJson($this->entry($day), $this->times)->assertJsonValidationErrors('date')->assertJsonPath('errors.date.0', 'This date is '.$message.'.');
        }
        foreach (['2026-12-16', '2026-12-18'] as $day) {
            $this->put($this->entry($day), $this->times)->assertSessionHasNoErrors();
        }
        $this->setPeriod(null, null, $this->user);
        $this->assertSame('2026-12-14', app(WorkPeriodService::class)->effectiveStart($this->user->fresh()));
    }

    public function test_history_is_retained_and_recalculated_and_outside_absence_never_counts(): void
    {
        $this->setPeriod('2026-12-14', '2026-12-18');
        $this->flushSession()->actingAs($this->user)->put($this->entry('2026-12-14'), $this->times + ['pm_status' => 'absent', 'pm_reason' => str_repeat('word ', 15)])->assertSessionHasNoErrors();
        $this->get('/logbook/dashboard')->assertViewHas('summary', fn ($s) => $s['required'] === 2400 && $s['rendered'] === 240 && $s['away'] === 1 && $s['daysLeft'] === 2);
        $this->setPeriod('2026-12-15', '2026-12-18', null, 1);
        $this->flushSession()->actingAs($this->user)->get('/logbook/dashboard')->assertSee('Outside work period')->assertViewHas('summary', fn ($s) => $s['required'] === 1920 && ! $s['rendered'] && ! $s['away'] && ! $s['counts']['absent']);
        $this->deleteJson($this->entry('2026-12-14'))->assertJsonValidationErrors('date');
        $this->setPeriod('2026-12-16', '2026-12-18', null, 1, 'count');
        $this->flushSession()->actingAs($this->user)->get('/logbook/dashboard')->assertViewHas('summary', fn ($s) => $s['rendered'] === 240 && ! $s['away']);
        $this->assertDatabaseCount('attendance_records', 1);
        $this->assertDatabaseHas('audit_logs', ['actor_id' => $this->admin->id, 'action' => 'work period updated']);
        $this->setPeriod('2026-12-14', '2026-12-18');
        $this->assertFalse((bool) AttendanceRecord::sole()->count_outside_period);
        $this->flushSession()->actingAs($this->user)->get('/logbook/dashboard')->assertViewHas('summary', fn ($s) => $s['away'] === 1);
    }

    public function test_open_period_half_holiday_and_exports(): void
    {
        $this->setPeriod('2026-12-11', null);
        $this->flushSession()->actingAs($this->user)->put($this->entry('2026-12-11'), $this->times);
        $this->setPeriod('2026-12-12', null, null, 1);
        $event = new CalendarAdjustment(['date' => '2026-12-15', 'type' => 'holiday', 'title' => 'City Day', 'applies_to' => 'am_only']);
        $event->created_by = $this->admin->id;
        $event->save();
        $this->flushSession()->actingAs($this->user)->get('/logbook/dashboard')->assertViewHas('summary', fn ($s) => $s['required'] === 1200 && $s['closed'] === 3);
        $file = $this->post('/logbook/records/export', ['format' => 'xlsx', 'scope' => 'mine', 'history' => 1])->assertDownload();
        $sheet = IOFactory::load($file->getFile()->getPathname())->getSheet(0);
        $this->assertSame('Work period: Dec 12, 2026 to Present', $sheet->getCell('A1')->getValue());
        $this->assertSame('12/16/2026', $sheet->getCell('A3')->getValue());
        $this->assertStringContainsString('Outside work period', $sheet->getCell('B'.$sheet->getHighestRow())->getValue());
    }

    public function test_personal_start_without_global_and_contradictory_dates(): void
    {
        $this->setPeriod('2026-12-15', null, $this->user);
        $this->putJson(route('period.update'), ['start_date' => '2026-12-01', 'end_date' => '2026-12-14'])->assertJsonValidationErrors('end_date');
        $this->flushSession()->actingAs($this->user->refresh())->put($this->entry('2026-12-16'), $this->times)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('attendance_records', 1);
        $this->setPeriod(null, null, $this->user, 1);
        $this->flushSession()->actingAs($this->user->refresh())->get('/logbook/dashboard')->assertViewHas('summary', fn ($s) => ! $s['required'] && ! $s['rendered']);
    }

    public function test_confirmation_rechecks_records_and_export_respects_count_choice(): void
    {
        $this->setPeriod('2026-12-14', '2026-12-16');
        $data = ['start_date' => '2026-12-15', 'end_date' => '2026-12-16'];
        $token = $this->putJson(route('period.update'), $data)->assertJsonPath('affected', 0)->json('confirmation');
        $this->flushSession()->actingAs($this->user)->put($this->entry('2026-12-14'), $this->times)->assertSessionHasNoErrors();
        $this->flushSession()->actingAs($this->admin)->putJson(route('period.update'), $data + ['confirmation' => $token])->assertJsonPath('affected', 1);
        $this->assertSame('2026-12-14', Setting::first()->logbook_start_date);
        $this->setPeriod('2026-12-15', '2026-12-16', null, 1, 'count');
        $export = ['format' => 'xlsx', 'scope' => 'selected', 'user_id' => $this->user->id, 'history' => 1];
        $file = $this->post('/logbook/records/export', $export)->assertDownload();
        $this->assertSame('4h 00m', IOFactory::load($file->getFile()->getPathname())->getSheetByName('Hours Summary')->getCell('B2')->getValue());
        $file = $this->post('/logbook/records/export', ['format' => 'docx'] + $export)->assertDownload();
        $zip = new \ZipArchive;
        $zip->open($file->getFile()->getPathname());
        $this->assertStringContainsString('Work period: Dec 15, 2026 to Dec 16, 2026', $zip->getFromName('word/document.xml'));
        $zip->close();
    }
}
