<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $casts = ['old_values' => 'array', 'new_values' => 'array'];

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public static function record(User $actor, Model $subject, string $action, ?array $before, ?array $after): void
    {
        $log = new self;
        $log->actor_id = $actor->id;
        $log->subject_type = $subject->getMorphClass();
        $log->subject_id = $subject->getKey();
        $log->action = $action;
        $log->old_values = $before;
        $log->new_values = $after;
        $log->save();
    }
}
