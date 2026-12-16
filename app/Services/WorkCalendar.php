<?php

namespace App\Services;

use App\Models\AttendanceRecord;
use App\Models\CalendarAdjustment;
use App\Models\Setting;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class WorkCalendar
{
    private Collection $dates;

    private Setting $settings;

    public function __construct()
    {
        $this->settings = (Setting::find(1) ?? new Setting);
        $this->dates = CalendarAdjustment::all()->groupBy('date');
    }

    public function preview(Setting $settings, ?CalendarAdjustment $original, array $changes): self
    {
        $next = clone $this;
        $next->settings = $settings;
        $next->dates = $this->dates->flatten(1)
            ->reject(fn ($item) => $original && $item->is($original))
            ->concat($changes)->groupBy('date');

        return $next;
    }

    // Explicit adjustments take precedence, except that only a voluntary special event opens a weekend.
    public function halves(string $date): array
    {
        $weekday = (int) date('N', strtotime($date));
        $off = in_array($weekday, $this->settings->weekdays, true);
        $parts = ['am' => null, 'pm' => null];
        foreach ($this->dates->get($date, []) as $event) {
            if ($off && $event->allow_voluntary_work && $event->type !== 'special_event') {
                $event = clone $event;
                $event->allow_voluntary_work = false;
            }
            foreach ($parts as $half => $_) {
                if (in_array($event->applies_to, ['whole_day', $half.'_only'], true)) {
                    $parts[$half] = $event;
                }
            }
        }
        if ($off && in_array(null, $parts, true)) {
            $fallback = new CalendarAdjustment(['date' => $date, 'type' => 'non_working', 'title' => date('l', strtotime($date)),
                'applies_to' => ! $parts['am'] && ! $parts['pm'] ? 'whole_day' : (! $parts['am'] ? 'am_only' : 'pm_only'),
                'description' => 'Default non-working weekday.', 'allow_voluntary_work' => false]);
            $parts['am'] ??= $fallback;
            $parts['pm'] ??= $fallback;
        }

        return $parts;
    }

    public function events(string $date): array
    {
        $parts = $this->halves($date);

        return array_values(array_filter([$parts['am'], $parts['pm'] === $parts['am'] ? null : $parts['pm']]));
    }

    public function blocked(string $date): array
    {
        return array_filter($this->halves($date), fn ($event) => $event && ! $event->allow_voluntary_work);
    }

    public function flagged(?AttendanceRecord $record): bool
    {
        if ($record) {
            foreach ($this->blocked($record->date) as $half => $event) {
                if ($record->{$half.'_in'} || $record->{$half.'_status'} !== 'present') {
                    return true;
                }
            }
        }

        return false;
    }

    public function picker(): array
    {
        $overrides = [];
        foreach ($this->dates->keys() as $date) {
            $overrides[$date] = count($this->blocked($date));
        }

        return ['weekdays' => $this->settings->weekdays, 'overrides' => $overrides];
    }

    public function countClosed(string $from, string $to, bool $halves = false): int
    {
        $start = CarbonImmutable::parse($from);
        $length = (int) $start->diffInDays(CarbonImmutable::parse($to)) + 1;
        $count = intdiv($length, 7) * count($this->settings->weekdays);
        for ($i = 0; $i < $length % 7; $i++) {
            $count += (int) in_array($start->addDays($i)->dayOfWeekIso, $this->settings->weekdays, true);
        }
        $units = $halves ? 2 : 1;
        $count *= $units;
        foreach ($this->dates->keys() as $date) {
            if ($date >= $from && $date <= $to) {
                $count += min($units, count($this->blocked($date))) - $units * (int) in_array((int) date('N', strtotime($date)), $this->settings->weekdays, true);
            }
        }

        return $count;
    }
}
