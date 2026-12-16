<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreWorkdayChangeRequest as StoreRequest;
use App\Models\AttendanceRecord;
use App\Models\AuditLog;
use App\Models\CalendarAdjustment;
use App\Models\Setting;
use App\Models\User;
use App\Models\WorkdayChangeRequest;
use App\Services\WorkCalendar;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class WorkdayChangeRequestController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->role === 'user', 403);

        $changes = WorkdayChangeRequest::with('reviewer:id,name')
            ->where('user_id', $request->user()->id)
            ->orderByDesc('id')
            ->paginate(15);

        return view('workday-requests.index', compact('changes'));
    }

    public function store(StoreRequest $request): RedirectResponse
    {
        $change = DB::transaction(function () use ($request) {
            Setting::calendar(true);
            $dates = $request->safe()->only(['close_date', 'open_date']);
            $this->assertDatesCanBeSwapped($dates['close_date'], $dates['open_date']);

            $change = WorkdayChangeRequest::create($dates + [
                'user_id' => $request->user()->id,
                'reason' => $request->validated('reason'),
            ]);
            AuditLog::record($request->user(), $change, 'workday change requested', null, $change->only([
                'user_id', 'close_date', 'open_date', 'reason', 'status',
            ]));

            return $change;
        });

        return redirect()->route('workday-requests.index')->with('notice', 'Your workday change request was sent to the administrator.');
    }

    public function adminIndex(): View
    {
        $changes = WorkdayChangeRequest::with(['requester:id,name,email', 'reviewer:id,name'])
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('id')
            ->paginate(20);
        $dates = $changes->getCollection()
            ->flatMap(fn (WorkdayChangeRequest $change) => [$change->close_date, $change->open_date])
            ->unique()
            ->all();
        $recordCounts = $dates
            ? AttendanceRecord::whereIn('date', $dates)->selectRaw('date, COUNT(*) as aggregate')->groupBy('date')->pluck('aggregate', 'date')
            : collect();

        foreach ($changes as $change) {
            $change->setAttribute('close_record_count', (int) $recordCounts->get($change->close_date, 0));
            $change->setAttribute('open_record_count', (int) $recordCounts->get($change->open_date, 0));
        }

        return view('admin.workday-change-requests', compact('changes'));
    }

    public function approve(Request $request, WorkdayChangeRequest $workdayChangeRequest): RedirectResponse
    {
        $validated = $request->validate(['decision' => ['nullable', Rule::in(['count', 'exclude'])]]);

        DB::transaction(function () use ($request, $workdayChangeRequest, $validated) {
            Setting::calendar(true);
            $change = WorkdayChangeRequest::query()->lockForUpdate()->findOrFail($workdayChangeRequest->id);
            $this->ensurePending($change);
            [$closing, $opening] = $this->assertDatesCanBeSwapped($change->close_date, $change->open_date);

            $closingRecords = AttendanceRecord::where('date', $change->close_date)->get();
            if ($closingRecords->isNotEmpty() && ! ($validated['decision'] ?? null)) {
                throw ValidationException::withMessages(['decision' => 'Choose whether existing hours on the date being closed should count.']);
            }

            $admin = $request->user();
            $closeDescription = $this->withPriorAdjustment($closing, "Approved make-up day off; work moved to {$change->open_date} in request #{$change->id}.");
            $openDescription = $this->withPriorAdjustment($opening, "Approved make-up workday for {$change->close_date} in request #{$change->id}.");
            $this->saveAdjustment($closing, $admin, [
                'date' => $change->close_date,
                'type' => 'non_working',
                'title' => 'Make-up day off',
                'description' => $closeDescription,
                'applies_to' => 'whole_day',
                'allow_voluntary_work' => false,
            ]);
            $this->saveAdjustment($opening, $admin, [
                'date' => $change->open_date,
                'type' => 'special_event',
                'title' => 'Make-up workday',
                'description' => $openDescription,
                'applies_to' => 'whole_day',
                'allow_voluntary_work' => true,
            ]);

            DB::table('attendance_records')->where('date', $change->close_date)->update([
                'am_count_closed' => ($validated['decision'] ?? null) === 'count',
                'pm_count_closed' => ($validated['decision'] ?? null) === 'count',
            ]);
            DB::table('attendance_records')->where('date', $change->open_date)->update([
                'am_count_closed' => false,
                'pm_count_closed' => false,
            ]);

            $before = $change->only(['status', 'reviewed_by', 'reviewed_at', 'decision']);
            $change->status = 'approved';
            $change->reviewed_by = $admin->id;
            $change->reviewed_at = now();
            $change->decision = $closingRecords->isNotEmpty() ? $validated['decision'] : null;
            $change->save();
            AuditLog::record($admin, $change, 'workday change approved', $before, $change->only([
                'status', 'reviewed_by', 'reviewed_at', 'decision', 'close_date', 'open_date',
            ]) + ['closing_records' => $closingRecords->count()]);
        });

        return redirect()->route('workday-requests.admin')->with('notice', 'The request was approved and both dates were updated.');
    }

    public function reject(Request $request, WorkdayChangeRequest $workdayChangeRequest): RedirectResponse
    {
        DB::transaction(function () use ($request, $workdayChangeRequest) {
            $change = WorkdayChangeRequest::query()->lockForUpdate()->findOrFail($workdayChangeRequest->id);
            $this->ensurePending($change);

            $before = $change->only(['status', 'reviewed_by', 'reviewed_at']);
            $change->status = 'rejected';
            $change->reviewed_by = $request->user()->id;
            $change->reviewed_at = now();
            $change->save();
            AuditLog::record($request->user(), $change, 'workday change rejected', $before, $change->only([
                'status', 'reviewed_by', 'reviewed_at', 'close_date', 'open_date',
            ]));
        });

        return redirect()->route('workday-requests.admin')->with('notice', 'The request was rejected.');
    }

    private function assertDatesCanBeSwapped(string $closeDate, string $openDate): array
    {
        $calendar = new WorkCalendar;
        if ($calendar->blocked($closeDate)) {
            throw ValidationException::withMessages(['close_date' => 'Choose a date that is currently a working day.']);
        }
        if (count($calendar->blocked($openDate)) !== 2) {
            throw ValidationException::withMessages(['open_date' => 'Choose a date that is currently closed for the whole day.']);
        }

        return [
            $this->wholeDayAdjustment($closeDate, 'close_date'),
            $this->wholeDayAdjustment($openDate, 'open_date'),
        ];
    }

    private function wholeDayAdjustment(string $date, string $field): ?CalendarAdjustment
    {
        $adjustments = CalendarAdjustment::where('date', $date)->get();
        if ($adjustments->count() > 1 || ($adjustments->isNotEmpty() && $adjustments->first()->applies_to !== 'whole_day')) {
            throw ValidationException::withMessages([$field => 'The date has a partial or overlapping calendar adjustment. Ask an administrator to resolve it first.']);
        }

        return $adjustments->first();
    }

    private function withPriorAdjustment(?CalendarAdjustment $adjustment, string $description): string
    {
        if (! $adjustment) {
            return $description;
        }

        $prior = "Previous adjustment: {$adjustment->type} — {$adjustment->title}.";
        if ($adjustment->description) {
            $prior .= ' '.$adjustment->description;
        }

        return $prior."\n".$description;
    }

    private function saveAdjustment(?CalendarAdjustment $adjustment, User $admin, array $values): void
    {
        $before = $adjustment?->toArray();
        $adjustment ??= new CalendarAdjustment;
        $adjustment->fill($values);
        $adjustment->created_by ??= $admin->id;
        $adjustment->save();
        AuditLog::record($admin, $adjustment, $before ? 'updated' : 'created', $before, $adjustment->toArray());
    }

    private function ensurePending(WorkdayChangeRequest $change): void
    {
        if ($change->status !== 'pending') {
            throw ValidationException::withMessages(['request' => 'This request has already been reviewed.']);
        }
    }
}
