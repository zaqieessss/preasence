<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('work_policies', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->enum('work_mode', ['wfo'])->default('wfo');
            $table->time('start_time')->default('08:00:00');
            $table->time('end_time')->default('17:00:00');
            $table->time('earliest_check_in_time')->default('06:30:00');
            $table->unsignedSmallInteger('late_tolerance_minutes')->default(15);
            $table->unsignedTinyInteger('weekly_grace_quota')->default(2);
            $table->json('working_days')->nullable();
            $table->boolean('require_gps_radius')->default(true);
            $table->boolean('require_logbook')->default(true);
            $table->boolean('is_flexible_hours')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('work_policies');
    }
};
