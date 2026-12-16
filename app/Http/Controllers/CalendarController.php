<?php

namespace App\Http\Controllers;

use App\Http\Requests\CalendarFilterRequest;
use App\Http\Requests\CalendarRequest;
use App\Models\AttendanceRecord;
use App\Models\AuditLog;
use App\Models\CalendarAdjustment;
use App\Models\Setting;
use App\Services\WorkCalendar;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CalendarController extends Controller
{
    public function index(CalendarFilterRequest $request, WorkCalendar $calendar): View
    {
        $events = CalendarAdjustment::query();
        $search = $request->boolean('filtered') ? session('filters.calendar.index') : $request->validated('search');
        if ($request->filled('month')) {
            $month = CarbonImmutable::parse($request->month.'-01');
            $events->whereBetween('date', [$month->toDateString(), $month->endOfMonth()->toDateString()]);
        }
        if ($request->filled('type')) {
            $events->where('type', $request->type);
        }
        if (filled($search)) {
            $like = '%'.$search.'%';
            $events->where(fn ($q) => $q->where('title', 'like', $like)->orWhere('description', 'like', $like));
        }

        return view('admin.calendar', [
            'search' => $search, 'events' => $events->orderByDesc('date')->orderBy('id')->paginate(15)->appends($request->except('search')),
            'settings' => (Setting::find(1) ?? new Setting), 'calendar' => $calendar,
        ]);
    }

    public function change(CalendarRequest $request, ?CalendarAdjustment $adjustment = null)
    {
        return DB::transaction(function () use ($request, $adjustment) {
            // Attendance writes take a shared lock on this same row.
            $settings = Setting::calendar(true);
            $calendar = new WorkCalendar;
            $existing = $adjustment?->exists ? CalendarAdjustment::findOrFail($adjustment->id) : null;
            $before = $existing?->toArray() ?? $settings->only('weekdays');
            $weekdayChange = $request->routeIs('calendar.weekdays');
            $changes = [];
            if ($weekdayChange) {
                $days = array_values(array_map('intval', $request->validated('weekdays', [])));
                sort($days);
                $settings->weekdays = $days;
            } elseif (! $request->isMethod('DELETE')) {
                $changes = $this->range($request, $existing, $settings);
            }
            $next = $calendar->preview($settings, $existing, $changes);
            $affected = $this->affected($calendar, $next, $existing, $changes, $weekdayChange);
            $payload = [$request->user()->id, $request->route()->getName(), $before, $settings->weekdays, $changes, $affected];
            $token = hash_hmac('sha256', json_encode($payload, JSON_THROW_ON_ERROR), config('app.key'));
            if (! $request->filled('confirmation') || ! hash_equals($token, $request->confirmation)) {
                return response()->json(['confirmation' => $token, 'affected' => count($affected)]);
            }
            if ($affected && ! $request->filled('decision')) {
                throw ValidationException::withMessages(['decision' => 'Choose how to count existing entries.']);
            }
            $actor = $request->user();
            $impact = ['affected_records' => count($affected), 'hours_decision' => $affected ? $request->decision : null];
            foreach (['am', 'pm'] as $half) {
                $ids = array_keys(array_filter($affected, fn ($halves) => in_array($half, $halves, true)));
                foreach (array_chunk($ids, 500) as $chunk) {
                    DB::table('attendance_records')->whereIn('id', $chunk)->update([$half.'_count_closed' => $request->decision === 'count']);
                }
            }
            if ($weekdayChange) {
                $settings->save();
                AuditLog::record($actor, $settings, 'weekdays updated', $before, $settings->only('weekdays') + $impact);
            } elseif ($request->isMethod('DELETE')) {
                $existing->delete();
                AuditLog::record($actor, $existing, 'deleted', $before + $impact, null);
            } else {
                foreach ($changes as $event) {
                    $edit = $event->exists;
                    $event->save();
                    AuditLog::record($actor, $event, $edit ? 'updated' : 'created', $edit ? $before : null, $event->toArray() + $impact);
                }
            }

            return response()->json(['saved' => true]);
        });
    }

    private function range(CalendarRequest $request, ?CalendarAdjustment $existing, Setting $settings): array
    {
        $input = $request->safe()->only(['title', 'type', 'description', 'applies_to']);
        $start = $request->validated('date');
        $end = $request->validated('end_date') ?? $start;
        $part = $input['applies_to'];
        $conflicts = CalendarAdjustment::whereBetween('date', [$start, $end])
            ->when($existing, fn ($q) => $q->whereKeyNot($existing->id))
            ->when($part !== 'whole_day', fn ($q) => $q->whereIn('applies_to', ['whole_day', $part]));
        if ($conflicts->exists()) {
            throw ValidationException::withMessages(['date' => 'This range overlaps an adjustment. Edit the existing date or select a different half.']);
        }
        $changes = [];
        $last = CarbonImmutable::parse($end);
        for ($day = CarbonImmutable::parse($start); $day <= $last; $day = $day->addDay()) {
            $event = (! $changes && $existing) ? clone $existing : new CalendarAdjustment;
            $event->fill($input);
            $event->date = $day->toDateString();
            $event->created_by ??= $request->user()->id;
            $event->allow_voluntary_work = $request->boolean('allow_voluntary_work');
            if ($event->allow_voluntary_work && $event->type !== 'special_event' && in_array($day->dayOfWeekIso, $settings->weekdays, true)) {
                throw ValidationException::withMessages(['type' => 'Use a voluntary special event to open a default non-working weekday.']);
            }
            $changes[] = $event;
        }

        return $changes;
    }

    private function affected(WorkCalendar $calendar, WorkCalendar $next, ?CalendarAdjustment $original, array $changes, bool $weekdays): array
    {
        $rows = AttendanceRecord::query();
        if (! $weekdays) {
            $dates = array_map(fn ($event) => $event->date, $changes);
            $rows->where(function ($q) use ($dates, $original) {
                if ($dates) {
                    $q->whereBetween('date', [$dates[0], end($dates)]);
                }
                if ($original) {
                    $q->orWhere('date', $original->date);
                }
            });
        }
        $affected = [];
        foreach ($rows->orderBy('id')->cursor() as $record) {
            $previous = $calendar->blocked($record->date);
            foreach ($next->blocked($record->date) as $half => $event) {
                $old = $previous[$half] ?? null;
                if ($old && $old->id === $event->id && (! $original || $event->id !== $original->id)) {
                    continue;
                }
                if ($record->{$half.'_in'} || $record->{$half.'_status'} !== 'present') {
                    $affected[$record->id][] = $half;
                }
            }
        }

        return $affected;
    }
}
