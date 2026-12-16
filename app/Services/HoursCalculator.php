<?php

namespace App\Services;

use App\Models\AttendanceRecord;
use App\Models\User;
use Carbon\Carbon;

class HoursCalculator
{
    public function __construct(public readonly WorkCalendar $calendar, public readonly WorkPeriodService $periods) {}

    private function minutes(string $time): int
    {
        return (int) substr($time, 0, 2) * 60 + (int) substr($time, 3, 2);
    }

    public function half(AttendanceRecord $record, string $half, ?User $person = null): int
    {
        $person ??= User::findOrFail($record->user_id);
        if (! $record->count_outside_period && ! $this->periods->isWithinPeriod($person, Carbon::parse($record->date))) {
            return 0;
        }
        if (isset($this->calendar->blocked($record->date)[$half]) && ! $record->{$half.'_count_closed'}) {
            return 0;
        }
        $in = $record->{$half.'_in'};
        $out = $record->{$half.'_out'};
        if ($record->{$half.'_status'} !== 'present' || ! $in || ! $out) {
            return 0;
        }

        return max(0, $this->minutes($out) - $this->minutes($in));
    }

    public function daily(AttendanceRecord $record, ?User $person = null): int
    {
        $person ??= User::findOrFail($record->user_id);

        return $this->half($record, 'am', $person) + $this->half($record, 'pm', $person);
    }

    public function summary(iterable $records, User $person): array
    {
        $from = $this->periods->effectiveStart($person);
        $end = $this->periods->effectiveEnd($person);
        $to = $end ?? today()->toDateString();
        $daysLeft = $end ? max(0, (int) today()->diffInDays(Carbon::parse($end))) : null;
        $closed = $required = 0;
        if ($from && $to >= $from) {
            $closed = $this->calendar->countClosed($from, $to);
            $days = 1 + (int) Carbon::parse($from)->diffInDays(Carbon::parse($to));
            $open = 2 * $days - $this->calendar->countClosed($from, $to, true);
            $required = min($person->required_hours * 60, (int) round($open * 30 * config('logbook.daily_hours')));
        }
        $rendered = $present = $away = 0;
        $counts = array_fill_keys(AttendanceRecord::ABSENCES, 0);
        foreach ($records as $record) {
            $minutes = $this->daily($record, $person);
            $rendered += $minutes;
            if ($this->periods->error($person, $record->date)) {
                continue;
            }
            $present += (int) ($minutes > 0);

            $statuses = array_diff_key(['am' => $record->am_status, 'pm' => $record->pm_status], $this->calendar->blocked($record->date));
            $types = array_intersect(AttendanceRecord::ABSENCES, $statuses);
            $away += (int) ! empty($types);
            foreach ($types as $type) {
                $counts[$type]++;
            }
        }
        $remaining = max(0, $required - $rendered);
        $progress = ! $required ? 0 : min(100, floor($rendered * 10000 / $required) / 100);

        return compact('end', 'daysLeft', 'closed', 'from', 'to', 'required', 'rendered', 'remaining', 'progress', 'present', 'away', 'counts');
    }

    public static function format(int $minutes): string
    {
        return sprintf('%dh %02dm', intdiv($minutes, 60), $minutes % 60);
    }
}
