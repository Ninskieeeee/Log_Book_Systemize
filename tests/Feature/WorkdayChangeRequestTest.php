<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\CalendarAdjustment;
use App\Models\User;
use App\Models\WorkdayChangeRequest;
use App\Services\HoursCalculator;
use App\Services\WorkCalendar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tests\WithWorkPeriod;

class WorkdayChangeRequestTest extends TestCase
{
    use RefreshDatabase;
    use WithWorkPeriod;

    private User $admin;

    private User $user;

    private array $dates = ['close_date' => '2026-12-21', 'open_date' => '2026-12-25'];

    private array $times = ['am_in' => '08:00', 'am_out' => '12:00', 'pm_in' => '13:00', 'pm_out' => '17:00'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->user = User::factory()->create(['name' => 'Maya Santos'])->refresh();
    }

    private function addHoliday(): CalendarAdjustment
    {
        $holiday = new CalendarAdjustment([
            'date' => $this->dates['open_date'],
            'type' => 'holiday',
            'title' => 'Christmas Day',
            'applies_to' => 'whole_day',
        ]);
        $holiday->created_by = $this->admin->id;
        $holiday->save();

        return $holiday;
    }

    private function submitRequest(): WorkdayChangeRequest
    {
        $this->actingAs($this->user)->post(route('workday-requests.store'), $this->dates + ['reason' => 'Move the workday to Friday.'])
            ->assertRedirect(route('workday-requests.index'));

        return WorkdayChangeRequest::sole();
    }

    public function test_request_changes_nothing_until_admin_approves_and_then_updates_both_dates(): void
    {
        $this->addHoliday();
        $change = $this->submitRequest();

        $this->assertSame('pending', $change->status);
        $this->assertSame([], app(WorkCalendar::class)->blocked($this->dates['close_date']));
        $this->assertCount(2, app(WorkCalendar::class)->blocked($this->dates['open_date']));
        $this->flushSession()->actingAs($this->user)->get(route('workday-requests.admin'))->assertForbidden();
        $this->post(route('workday-requests.approve', $change))->assertForbidden();
        $this->get(route('workday-requests.index'))->assertOk()->assertSee('Pending')->assertSee('Move the workday to Friday.');

        $this->flushSession()->actingAs($this->admin)->get(route('workday-requests.admin'))
            ->assertOk()->assertSee('Maya Santos')->assertSee('Approve and apply')->assertSee('>1</span>', false);
        $this->post(route('workday-requests.approve', $change))->assertRedirect(route('workday-requests.admin'));

        $this->assertSame('approved', $change->fresh()->status);
        $this->assertCount(2, app(WorkCalendar::class)->blocked($this->dates['close_date']));
        $this->assertSame([], app(WorkCalendar::class)->blocked($this->dates['open_date']));
        $this->assertDatabaseHas('calendar_adjustments', [
            'date' => $this->dates['close_date'],
            'type' => 'non_working',
            'title' => 'Make-up day off',
        ]);
        $this->assertDatabaseHas('calendar_adjustments', [
            'date' => $this->dates['open_date'],
            'type' => 'special_event',
            'title' => 'Make-up workday',
            'allow_voluntary_work' => true,
        ]);
        $this->flushSession()->actingAs($this->user)
            ->put(route('attendance.write', [$this->user, $this->dates['close_date']]), $this->times)
            ->assertSessionHasErrors('date');
        $this->put(route('attendance.write', [$this->user, $this->dates['open_date']]), $this->times)->assertSessionHasNoErrors();
    }

    public function test_approval_preserves_records_and_requires_count_decision_for_closed_date_hours(): void
    {
        $this->addHoliday();
        $this->user->forceFill(['required_hours' => 80])->save();
        $this->flushSession()->actingAs($this->user)
            ->put(route('attendance.write', [$this->user, $this->dates['close_date']]), $this->times)
            ->assertSessionHasNoErrors();

        $openingRecord = new AttendanceRecord;
        $openingRecord->user_id = $this->user->id;
        $openingRecord->date = $this->dates['open_date'];
        $openingRecord->pm_in = '13:00';
        $openingRecord->pm_out = '17:00';
        $openingRecord->pm_count_closed = true;
        $openingRecord->save();
        $change = $this->submitRequest();

        $this->flushSession()->actingAs($this->admin)
            ->post(route('workday-requests.approve', $change))
            ->assertSessionHasErrors('decision');
        $this->assertSame('pending', $change->fresh()->status);
        $this->post(route('workday-requests.approve', $change), ['decision' => 'exclude'])->assertRedirect();

        $closingRecord = AttendanceRecord::where('date', $this->dates['close_date'])->sole();
        $openingRecord->refresh();
        $this->assertSame(0, app(HoursCalculator::class)->daily($closingRecord));
        $this->assertSame(0, $openingRecord->pm_count_closed);
        $this->assertSame(240, app(HoursCalculator::class)->daily($openingRecord));
        $this->assertSame('exclude', $change->fresh()->decision);
    }

    public function test_requests_must_swap_dates_in_the_same_week_and_only_from_closed_days(): void
    {
        $this->flushSession()->actingAs($this->user)->post(route('workday-requests.store'), [
            'close_date' => '2026-12-21',
            'open_date' => '2026-12-28',
            'reason' => 'Move the workday to next Monday.',
        ])->assertSessionHasErrors('open_date');
        $this->assertDatabaseCount('workday_change_requests', 0);

        $this->post(route('workday-requests.store'), $this->dates + ['reason' => 'Move the workday to Friday.'])
            ->assertSessionHasErrors('open_date');
        $this->assertDatabaseCount('workday_change_requests', 0);
    }

    public function test_admin_can_choose_to_count_existing_hours_on_the_closed_date(): void
    {
        $this->addHoliday();
        $this->flushSession()->actingAs($this->user)
            ->put(route('attendance.write', [$this->user, $this->dates['close_date']]), $this->times)
            ->assertSessionHasNoErrors();
        $change = $this->submitRequest();

        $this->flushSession()->actingAs($this->admin)
            ->post(route('workday-requests.approve', $change), ['decision' => 'count'])
            ->assertRedirect(route('workday-requests.admin'));

        $this->assertSame(480, app(HoursCalculator::class)->daily(AttendanceRecord::where('date', $this->dates['close_date'])->sole()));
        $this->assertSame('count', $change->fresh()->decision);
    }

    public function test_admin_can_reject_without_changing_the_calendar(): void
    {
        $this->addHoliday();
        $change = $this->submitRequest();

        $this->flushSession()->actingAs($this->admin)
            ->post(route('workday-requests.reject', $change))
            ->assertRedirect(route('workday-requests.admin'));

        $this->assertSame('rejected', $change->fresh()->status);
        $this->assertSame([], app(WorkCalendar::class)->blocked($this->dates['close_date']));
        $this->assertCount(2, app(WorkCalendar::class)->blocked($this->dates['open_date']));
    }
}
