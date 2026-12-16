<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AttendanceRecord extends Model
{
    public const TIMES = ['am_in', 'am_out', 'pm_in', 'pm_out'];

    public const ABSENCES = ['leave', 'excuse', 'absent'];

    public function snapshot(): array
    {
        return $this->times() + $this->only(['am_status', 'am_reason', 'pm_status', 'pm_reason']);
    }

    protected $fillable = self::TIMES;

    public function times(): array
    {
        return collect(self::TIMES)->mapWithKeys(fn ($key) => [
            $key => $this->$key === null ? null : substr($this->$key, 0, 5),
        ])->all();
    }
}
