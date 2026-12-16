<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['admin', 'user'])->default('user');
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('required_hours')->default(480);
            $table->index(['role', 'name']);
        });

        Schema::create('attendance_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->date('date')->index();
            foreach (['am', 'pm'] as $half) {
                $table->time($half.'_in')->nullable();
                $table->time($half.'_out')->nullable();
                $table->enum($half.'_status', ['present', 'leave', 'excuse', 'absent'])->default('present');
                $table->text($half.'_reason')->nullable();
            }
            $table->timestamps();
            $table->unique(['user_id', 'date']);
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action')->index();
            $table->morphs('subject');
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('attendance_records');
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role', 'name']);
            $table->dropColumn(['role', 'is_active', 'required_hours']);
        });
    }
};
