<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('overtime_requests', function (Blueprint $table) {
            $table->time('start_time')->nullable()->change();
            $table->timestamp('check_in_at')->nullable()->after('supervisor_name');
            $table->decimal('check_in_lat', 10, 7)->nullable()->after('check_in_at');
            $table->decimal('check_in_lng', 10, 7)->nullable()->after('check_in_lat');
            $table->string('check_in_photo')->nullable()->after('check_in_lng');
            $table->string('proof_attachment')->nullable()->after('check_out_photo');
            $table->timestamp('proof_deadline_at')->nullable()->after('proof_attachment');
            $table->timestamp('start_time_edited_at')->nullable()->after('proof_deadline_at');
            $table->timestamp('end_time_edited_at')->nullable()->after('start_time_edited_at');
        });
    }

    public function down(): void
    {
        Schema::table('overtime_requests', function (Blueprint $table) {
            $table->dropColumn([
                'check_in_at',
                'check_in_lat',
                'check_in_lng',
                'check_in_photo',
                'proof_attachment',
                'proof_deadline_at',
                'start_time_edited_at',
                'end_time_edited_at',
            ]);
        });
    }
};
