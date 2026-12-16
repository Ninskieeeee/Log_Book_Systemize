<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CalendarAdjustment extends Model
{
    public const TYPES = ['holiday' => 'Holiday', 'non_working' => 'Non-working', 'suspension' => 'Suspension', 'special_event' => 'Special event'];

    public const PARTS = ['whole_day' => 'Whole day', 'am_only' => 'AM only', 'pm_only' => 'PM only'];

    protected $fillable = ['date', 'type', 'title', 'description', 'applies_to', 'allow_voluntary_work'];

    protected $casts = ['allow_voluntary_work' => 'boolean'];

    public function label(): string
    {
        return strtoupper(self::TYPES[$this->type]).' – '.$this->title.' · '.self::PARTS[$this->applies_to];
    }
}
