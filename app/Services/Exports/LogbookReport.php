<?php

namespace App\Services\Exports;

use App\Models\AttendanceRecord;
use App\Models\CalendarAdjustment;
use App\Models\User;
use App\Services\HoursCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

class LogbookReport
{
    public const HEADINGS = ['DATE', 'NAME', 'A.M. IN', 'A.M. OUT', 'P.M. IN', 'P.M. OUT'];

    public const TOTALS = ['NAME', 'HOURS RENDERED'];

    public const REASONS = ['DATE', 'NAME', 'HALF', 'TYPE', 'REASON'];

    public const HOLIDAYS = ['DATE', 'TYPE', 'TITLE', 'APPLIES TO'];

    public array $holidays = [];

    public array $rows = [];

    public array $totals = [];

    public array $reasons = [];

    public string $range;

    public string $period;

    public function __construct(array $options, ?int $userId, public bool $includeReasons, HoursCalculator $hours, User $viewer)
    {
        $periods = $hours->periods;
        $this->period = $periods->label($viewer);
        $from = CarbonImmutable::parse($options['from']);
        $to = CarbonImmutable::parse($options['to']);
        $this->range = $from->format('m/d/Y').' – '.$to->format('m/d/Y');
        $people = User::where('role', 'user')->when($userId !== null, fn ($q) => $q->whereKey($userId))
            ->orderBy('name')->orderBy('id')->get(['id', 'name', 'start_date', 'end_date']);
        $limit = (int) config('logbook.export_rows');
        if ($people->isEmpty() || ($from->diffInDays($to) + 1) * $people->count() > $limit) {
            throw ValidationException::withMessages(['scope' => "Choose a range and scope containing 1 to {$limit} user-date rows."]);
        }
        $columns = ['date', 'user_id', 'am_status', 'pm_status', 'count_outside_period', 'am_count_closed', 'pm_count_closed', ...AttendanceRecord::TIMES];
        if ($includeReasons) {
            array_push($columns, 'am_reason', 'pm_reason');
        }
        $history = $options['history'] ?? false;
        $records = AttendanceRecord::whereIn('user_id', $people->modelKeys())
            ->when(! $history, fn ($q) => $q->whereBetween('date', [$options['from'], $options['to']]))
            ->get($columns)->groupBy('user_id')->map->keyBy('date');
        $dates = [];
        for ($day = $to; $day >= $from; $day = $day->subDay()) {
            $key = $day->toDateString();
            if (! $periods->error($viewer, $key)) {
                $dates[$key] = true;
            }
        }
        foreach ($people as $person) {
            $minutes = 0;
            foreach ($records[$person->id] ?? [] as $record) {
                $outside = $periods->error($person, $record->date);
                if ($outside || (isset($dates[$record->date]) && $dates[$record->date])) {
                    $dates[$record->date] ??= false;
                    $minutes += $hours->daily($record, $person);
                }
            }
            $this->totals[] = [$person->name, HoursCalculator::format($minutes)];
        }
        krsort($dates);
        foreach ($dates as $key => $inRange) {
            $group = $people->filter(function ($person) use ($records, $key, $inRange, $periods) {
                return $periods->error($person, $key) ? isset($records[$person->id][$key]) : $inRange;
            })->values();
            if ($group->isEmpty()) {
                continue;
            }
            $day = CarbonImmutable::parse($key);
            if ($this->rows) {
                $this->rows[] = array_fill(0, 6, '');
            }
            $date = $day->format('m/d/Y');
            $blocked = $hours->calendar->blocked($day->toDateString());
            $labels = [];
            foreach ($hours->calendar->events($day->toDateString()) as $event) {
                $labels[] = $event->label().($event->allow_voluntary_work ? ' · Voluntary work allowed' : '');
                $this->holidays[] = [$date, CalendarAdjustment::TYPES[$event->type], $event->title, CalendarAdjustment::PARTS[$event->applies_to]];
            }
            if ($labels) {
                $this->rows[] = [implode(' / ', $labels)];
            }
            foreach ($group as $index => $person) {
                $record = $records[$person->id][$day->toDateString()] ?? null;
                $outside = $periods->error($person, $key);
                $row = [$index === 0 ? $date : '', $person->name.($outside ? ' · Outside work period' : '')];
                foreach (['am', 'pm'] as $half) {
                    if (isset($blocked[$half])) {
                        array_push($row, '–', '–');

                        continue;
                    }
                    $status = $record?->{$half.'_status'} ?? 'present';
                    if ($status !== 'present') {
                        array_push($row, '–', '–');
                        if ($includeReasons && ! $outside) {
                            $this->reasons[] = [$date, $person->name, strtoupper($half), ucfirst($status), $record->{$half.'_reason'}];
                        }
                    } else {
                        foreach (['in', 'out'] as $part) {
                            $time = $record?->{$half.'_'.$part};
                            $row[] = $time ? date($half === 'pm' && (int) $time < 12 ? 'g:i A' : 'g:i', strtotime($time)) : '';
                        }
                    }
                }
                $this->rows[] = $row;
            }
        }
    }
}
