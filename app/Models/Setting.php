<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $attributes = ['weekdays' => '[6,7]'];

    public static function calendar(bool $exclusive): self
    {
        self::unguarded(fn () => self::firstOrCreate(['id' => 1]));

        return self::query()->lock($exclusive)->findOrFail(1);
    }

    protected $casts = ['weekdays' => 'array'];
}
