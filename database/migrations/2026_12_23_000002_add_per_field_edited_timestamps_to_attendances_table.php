<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->timestamp('check_in_edited_at')->nullable()->after('times_edited_at');
            $table->timestamp('check_out_edited_at')->nullable()->after('check_in_edited_at');
        });
    }

    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropColumn(['check_in_edited_at', 'check_out_edited_at']);
        });
    }
};
