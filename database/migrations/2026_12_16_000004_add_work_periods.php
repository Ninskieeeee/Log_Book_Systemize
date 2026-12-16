<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['settings' => 'logbook_', 'users' => ''] as $table => $prefix) {
            Schema::table($table, function (Blueprint $schema) use ($prefix) {
                $schema->date($prefix.'start_date')->nullable();
                $schema->date($prefix.'end_date')->nullable();
            });
        }
        Schema::table('attendance_records', function (Blueprint $table) {
            $table->boolean('count_outside_period')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('attendance_records', fn (Blueprint $table) => $table->dropColumn('count_outside_period'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['start_date', 'end_date']));
        Schema::table('settings', fn (Blueprint $table) => $table->dropColumn(['logbook_start_date', 'logbook_end_date']));
    }
};
