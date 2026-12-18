<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 25)->nullable()->after('email');
            $table->enum('role', ['admin', 'supervisor', 'pkl', 'magang', 'freelancer'])->default('pkl')->after('password');
            $table->string('institution_or_division')->nullable()->after('role');
            $table->foreignId('work_policy_id')->nullable()->after('institution_or_division')->constrained('work_policies')->nullOnDelete();
            $table->foreignId('office_location_id')->nullable()->after('work_policy_id')->constrained('office_locations')->nullOnDelete();
            $table->string('avatar_path')->nullable()->after('office_location_id');
            $table->string('fcm_token')->nullable()->after('avatar_path');
            $table->boolean('is_active')->default(true)->after('fcm_token');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('work_policy_id');
            $table->dropConstrainedForeignId('office_location_id');
            $table->dropColumn([
                'phone',
                'role',
                'institution_or_division',
                'avatar_path',
                'fcm_token',
                'is_active',
            ]);
        });
    }
};
