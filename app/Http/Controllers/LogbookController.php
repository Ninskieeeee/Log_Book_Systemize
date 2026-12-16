<?php

namespace App\Http\Controllers;

use App\Http\Requests\AttendanceRequest;
use App\Http\Requests\LogbookRequest;
use App\Models\AttendanceRecord;
use App\Models\AuditLog;
use App\Models\Setting;
use App\Models\User;
use App\Services\WorkCalendar;
use App\Services\WorkPeriodService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class LogbookController extends Controller
{
    public function index(LogbookRequest $request, WorkCalendar $calendar, WorkPeriodService $periods): View
    {
        $filters = $request->validated();
        $search = $request->boolean('filtered') ? session('filters.logbook') : $request->validated('name');
        $viewer = $request->user();
        $min = $periods->effectiveStart($viewer);
        $max = $periods->effectiveEnd($viewer);
        if (! $min) {
            return view('logbook.index', ['min' => null, 'calendar' => $calendar]);
        }
        $start = CarbonImmutable::parse(max($min, $filters['from'] ?? $min));
        $end = CarbonImmutable::parse(min($max ?? '9999-12-31', $filters['to'] ?? max(today()->toDateString(), $start->toDateString())));
        if ($end < $start) {
            return view('logbook.index', ['min' => $min, 'calendar' => $calendar, 'invalidRange' => true]);
        }
        $total = (int) $start->diffInDays($end) + 1;
        $size = 7;
        $page = min($filters['page'] ?? 1, (int) ceil($total / $size));
        $offset = ($page - 1) * $size;
        $dates = collect(range($offset, min($offset + $size, $total) - 1))
            ->map(fn ($i) => $end->subDays($i)->toDateString());
        $days = (new LengthAwarePaginator($dates, $total, $size, $page, ['path' => route('logbook')]))->appends($request->only(['filtered', 'from', 'to']));
        $people = User::where('role', 'user')
            ->when(filled($search), fn ($q) => $q->where('name', 'like', '%'.$search.'%'))
            ->orderBy('name')->orderBy('id')->get(['id', 'name', 'role', 'start_date', 'end_date']);
        $records = AttendanceRecord::whereIn('date', $dates)->whereIn('user_id', $people->modelKeys())
            ->get()->groupBy('date')->map->keyBy('user_id');

        $exportUsers = $request->user()->role === 'admin'
            ? User::where('role', 'user')->orderBy('name')->get(['id', 'name', 'email', 'start_date', 'end_date'])
            : null;

        return view('logbook.index', compact('search', 'viewer', 'periods', 'min', 'max', 'calendar', 'exportUsers', 'days', 'people', 'records', 'start', 'end'));
    }

    public function write(AttendanceRequest $request, User $owner, string $day): RedirectResponse
    {
        $delete = $request->isMethod('DELETE');
        DB::transaction(function () use ($request, $owner, $day, $delete) {
            $settings = Setting::calendar(false);
            $owner = User::whereKey($owner)->lockForUpdate()->firstOrFail();
            $request->guardPeriod($owner, new WorkPeriodService($settings));
            $calendar = new WorkCalendar;
            $blocked = $calendar->blocked($day);
            $request->guardCalendar($blocked);

            $record = AttendanceRecord::where(['user_id' => $owner->id, 'date' => $day])->first() ?? new AttendanceRecord;
            $before = $record->exists ? $record->snapshot() : null;
            abort_if($delete && ! $record->exists, 404);
            // A partial closure protects historical data even when the open half is cleared.
            if ($delete && ! $calendar->flagged($record)) {
                $record->delete();
            } else {
                $record->user_id = $owner->id;
                $record->date = $day;
                foreach (['am', 'pm'] as $half) {
                    if (isset($blocked[$half])) {
                        continue;
                    }
                    foreach (['in', 'out', 'reason', 'status'] as $field) {
                        $key = $half.'_'.$field;
                        $default = $field === 'status' ? 'present' : null;
                        $record->$key = $delete ? $default : $request->validated($key, $default);
                    }
                    $record->{$half.'_count_closed'} = false;
                }
                if ($before === $record->snapshot()) {
                    return;
                }
                $record->save();
            }
            $delete = ! $record->exists;
            $context = ['user_id' => $owner->id, 'date' => $day];
            AuditLog::record($request->user(), $record,
                $delete ? 'deleted' : ($before ? 'updated' : 'created'),
                $before ? $context + $before : null,
                $delete ? null : $context + $record->snapshot()
            );
        });

        return back()->with('notice', $delete ? 'Time entry deleted.' : 'Time entry saved.');
    }
}
