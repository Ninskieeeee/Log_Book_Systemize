<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected static function booted(): void
    {
        static::creating(function (User $user) {
            if ($user->role === 'admin') {
                $user->user_number = null;

                return;
            }
            $user->role = 'user';
            $user->user_number = DB::transaction(function () {
                // Write first so SQLite serializes concurrent allocations too.
                $table = DB::table('settings');
                $table->insertOrIgnore(['id' => 1, 'weekdays' => '[6,7]', 'created_at' => now(), 'updated_at' => now()]);
                $table->where('id', 1)->increment('last_user_number');

                return $table->lockForUpdate()->value('last_user_number');
            });
        });
    }

    public function accountLabel(): string
    {
        return $this->role === 'admin' ? 'Admin' : 'User '.$this->user_number;
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'required_hours',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'password_changed_at' => 'datetime',
            'required_hours' => 'integer',
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
