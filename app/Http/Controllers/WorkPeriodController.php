<?php

namespace App\Http\Controllers;

use App\Http\Requests\WorkPeriodRequest;
use App\Models\AttendanceRecord;
use App\Models\AuditLog;
use App\Models\Setting;
use App\Models\User;
use App\Services\WorkPeriodService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class WorkPeriodController extends Controller
{
    public function edit(): View
    {
        return view('admin.period', ['settings' => Setting::find(1) ?? new Setting]);
    }

    public function update(WorkPeriodRequest $request, ?User $person = null): JsonResponse
    {
        return DB::transaction(function () use ($request, $person) {
            $settings = Setting::calendar(true);
            $individual = $person?->exists;
            $target = $individual ? User::where('role', 'user')->lockForUpdate()->findOrFail($person->id) : $settings;
            $prefix = $individual ? '' : 'logbook_';
            $fields = [$prefix.'start_date', $prefix.'end_date'];
            $before = $target->only($fields);
            $target->{$fields[0]} = $request->validated('start_date');
            $target->{$fields[1]} = $request->validated('end_date');
            $after = $target->only($fields);
            $periods = new WorkPeriodService($settings);
            $people = $individual ? collect([$target])->keyBy('id') : User::where('role', 'user')->get(['id', 'name', 'start_date', 'end_date'])->keyBy('id');
            foreach ($people->concat([$request->user()]) as $user) {
                $start = $periods->effectiveStart($user);
                $end = $periods->effectiveEnd($user);
                if ($end && $start && $end < $start) {
                    throw ValidationException::withMessages(['end_date' => 'End date precedes the effective start date for '.$user->name.'. Check inherited dates.']);
                }
            }
            $outside = [];
            $reset = [];
            $query = AttendanceRecord::when($individual, fn ($q) => $q->where('user_id', $target->id));
            foreach ($query->orderBy('id')->cursor() as $record) {
                $user = $people->get($record->user_id);
                if (! $user) {
                    continue;
                }
                if (! $individual && ($user->start_date || $before['logbook_start_date'] === $after['logbook_start_date'])
                    && ($user->end_date || $before['logbook_end_date'] === $after['logbook_end_date'])) {
                    continue;
                }
                if ($periods->error($user, $record->date)) {
                    $outside[] = $record->id;
                } elseif ($record->count_outside_period) {
                    $reset[] = $record->id;
                }
            }
            $token = hash_hmac('sha256', json_encode([$request->user()->id, $target->getMorphClass(), $target->id, $settings->only(['logbook_start_date', 'logbook_end_date']), $before, $after, $outside], JSON_THROW_ON_ERROR), config('app.key'));
            if (! hash_equals($token, (string) $request->validated('confirmation'))) {
                return response()->json(['affected' => count($outside), 'confirmation' => $token]);
            }
            $count = $request->validated('decision') === 'count';
            foreach ([$outside, $reset] as $index => $ids) {
                foreach (array_chunk($ids, 500) as $chunk) {
                    DB::table('attendance_records')->whereIn('id', $chunk)->update(['count_outside_period' => $index === 0 && $count]);
                }
            }
            $target->save();
            AuditLog::record($request->user(), $target, 'work period updated', $before, $after + ['affected_records' => count($outside), 'hours_decision' => $count ? 'count' : 'exclude']);
            $request->session()->flash('notice', 'Work period saved.');

            return response()->json(['saved' => true]);
        });
    }
}
