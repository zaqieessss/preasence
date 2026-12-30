<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->text('fcm_token')->nullable()->change();
            $table->index(['role', 'is_active'], 'users_role_is_active_index');
        });

        Schema::table('attendances', function (Blueprint $table) {
            $table->index('approval_status', 'attendances_approval_status_index');
            $table->index('updated_at', 'attendances_updated_at_index');
        });

        Schema::table('leave_requests', function (Blueprint $table) {
            $table->index('status', 'leave_requests_status_index');
            $table->index('updated_at', 'leave_requests_updated_at_index');
        });

        Schema::table('attendance_corrections', function (Blueprint $table) {
            $table->index('status', 'attendance_corrections_status_index');
            $table->index('updated_at', 'attendance_corrections_updated_at_index');
        });

        Schema::table('overtime_requests', function (Blueprint $table) {
            $table->index(['status', 'date'], 'overtime_requests_status_date_index');
            $table->index('updated_at', 'overtime_requests_updated_at_index');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('users_role_is_active_index');
        });

        Schema::table('attendances', function (Blueprint $table) {
            $table->dropIndex('attendances_approval_status_index');
            $table->dropIndex('attendances_updated_at_index');
        });

        Schema::table('leave_requests', function (Blueprint $table) {
            $table->dropIndex('leave_requests_status_index');
            $table->dropIndex('leave_requests_updated_at_index');
        });

        Schema::table('attendance_corrections', function (Blueprint $table) {
            $table->dropIndex('attendance_corrections_status_index');
            $table->dropIndex('attendance_corrections_updated_at_index');
        });

        Schema::table('overtime_requests', function (Blueprint $table) {
            $table->dropIndex('overtime_requests_status_date_index');
            $table->dropIndex('overtime_requests_updated_at_index');
        });
    }
};
