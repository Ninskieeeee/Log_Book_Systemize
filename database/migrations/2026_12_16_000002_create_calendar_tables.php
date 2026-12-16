<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendance_records', function (Blueprint $table) {
            $table->boolean('am_count_closed')->default(false);
            $table->boolean('pm_count_closed')->default(false);
        });
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->json('weekdays');

            $table->timestamps();
        });
        Schema::create('calendar_adjustments', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->enum('type', ['holiday', 'non_working', 'suspension', 'special_event']);
            $table->string('title');
            $table->text('description')->nullable();
            $table->enum('applies_to', ['whole_day', 'am_only', 'pm_only'])->default('whole_day');
            $table->boolean('allow_voluntary_work')->default(false);

            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['date', 'applies_to']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calendar_adjustments');
        Schema::dropIfExists('settings');
        Schema::table('attendance_records', function (Blueprint $table) {
            $table->dropColumn(['am_count_closed', 'pm_count_closed']);
        });
    }
};
