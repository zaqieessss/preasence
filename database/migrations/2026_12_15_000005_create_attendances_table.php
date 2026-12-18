<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('office_location_id')->nullable()->constrained('office_locations')->nullOnDelete();
            $table->date('date');
            $table->enum('work_mode', ['wfo'])->default('wfo');

            $table->dateTime('check_in_at')->nullable();
            $table->decimal('check_in_lat', 10, 7)->nullable();
            $table->decimal('check_in_lng', 10, 7)->nullable();
            $table->string('check_in_photo')->nullable();
            $table->enum('check_in_status', ['on_time', 'grace', 'late'])->nullable();
            $table->unsignedInteger('late_minutes')->default(0);
            $table->boolean('used_grace_tolerance')->default(false);

            $table->enum('approval_status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('approved_at')->nullable();
            $table->text('approval_note')->nullable();

            $table->dateTime('check_out_at')->nullable();
            $table->decimal('check_out_lat', 10, 7)->nullable();
            $table->decimal('check_out_lng', 10, 7)->nullable();
            $table->string('check_out_photo')->nullable();

            $table->unsignedInteger('work_duration_minutes')->nullable();
            $table->text('logbook_note')->nullable();
            $table->boolean('is_corrected')->default(false);
            $table->timestamps();

            $table->unique(['user_id', 'date']);
            $table->index(['date', 'check_in_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};
