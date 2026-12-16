<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;

class WorkPeriodService
{
    public const NOTICE = 'The admin has not set a start date yet.';

    private Setting $settings;

    public function __construct(?Setting $settings = null)
    {
        $this->settings = $settings?->exists ? $settings : (Setting::find(1) ?? new Setting);
    }

    public function effectiveStart(User $user): ?string
    {
        return $user->start_date ?? $this->settings->logbook_start_date;
    }

    public function effectiveEnd(User $user): ?string
    {
        return $user->end_date ?? $this->settings->logbook_end_date;
    }

    public function isWithinPeriod(User $user, Carbon $date): bool
    {
        return $this->error($user, $date->toDateString()) === null;
    }

    public function error(User $user, string $day): ?string
    {
        $start = $this->effectiveStart($user);
        $end = $this->effectiveEnd($user);

        return match (true) {
            ! $start => self::NOTICE,
            $day < $start => 'This date is before your start date.',
            $end && $day > $end => 'This date is after your end date.',
            default => null,
        };
    }

    public function label(User $user, string $open = 'Present'): string
    {
        $start = $this->effectiveStart($user);
        $end = $this->effectiveEnd($user);

        return 'Work period: '.($start ? Carbon::parse($start)->format('M j, Y') : 'Not set').' to '.($end ? Carbon::parse($end)->format('M j, Y') : $open);
    }
}
