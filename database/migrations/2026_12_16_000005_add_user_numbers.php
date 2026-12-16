<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->unsignedBigInteger('user_number')->nullable()->unique());
        Schema::table('settings', fn (Blueprint $table) => $table->unsignedBigInteger('last_user_number')->default(0));
        DB::transaction(function () {
            $number = 0;
            foreach (DB::table('users')->where('role', 'user')->orderBy('id')->pluck('id') as $id) {
                DB::table('users')->where('id', $id)->update(['user_number' => ++$number]);
            }
            if ($number) {
                DB::table('settings')->insertOrIgnore(['id' => 1, 'weekdays' => '[6,7]']);
                DB::table('settings')->where('id', 1)->update(['last_user_number' => $number]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('settings', fn (Blueprint $table) => $table->dropColumn('last_user_number'));
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['user_number']);
            $table->dropColumn('user_number');
        });
    }
};
