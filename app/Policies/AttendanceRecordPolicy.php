<?php

namespace App\Policies;

use App\Models\User;
use App\Services\WorkPeriodService;
use Carbon\Carbon;

class AttendanceRecordPolicy
{
    public function writeDate(User $actor, User $owner, Carbon $date, WorkPeriodService $periods): bool
    {
        return $this->manageRow($actor, $owner) && $periods->isWithinPeriod($owner, $date);
    }

    public function manageHalf(User $actor, User $owner, string $half, array $blocked): bool
    {
        return $this->manageRow($actor, $owner) && ! isset($blocked[$half]);
    }

    public function manageRow(User $actor, User $owner): bool
    {
        return $actor->role === 'user' && $actor->is($owner);
    }
}
