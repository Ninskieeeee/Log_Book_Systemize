<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! User::where('role', 'admin')->exists()) {
            $email = strtolower(config('admin.email'));
            if (User::where('email', $email)->exists()) {
                throw new \RuntimeException('The configured administrator email is already in use. Set ADMIN_EMAIL to an unused address.');
            }

            User::forceCreate([
                'name' => config('admin.name'),
                'email' => $email,
                'role' => 'admin',
                'is_active' => true,
                'email_verified_at' => now(),
                'password' => Hash::make(config('admin.password')),
            ]);
        }

        $this->call(PhilippineHolidaysSeeder::class);
    }
}
