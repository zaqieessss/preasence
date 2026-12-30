<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->string('checkout_approval_status', 20)->nullable()->after('check_out_photo');
            $table->foreignId('checkout_approved_by')->nullable()->after('checkout_approval_status')->constrained('users')->nullOnDelete();
            $table->timestamp('checkout_approved_at')->nullable()->after('checkout_approved_by');
            $table->text('checkout_approval_note')->nullable()->after('checkout_approved_at');
            $table->index('checkout_approval_status', 'attendances_checkout_approval_status_index');
        });

        DB::table('attendances')
            ->whereNotNull('check_out_at')
            ->whereNull('checkout_approval_status')
            ->update(['checkout_approval_status' => 'approved']);
    }

    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropIndex('attendances_checkout_approval_status_index');
            $table->dropConstrainedForeignId('checkout_approved_by');
            $table->dropColumn([
                'checkout_approval_status',
                'checkout_approved_at',
                'checkout_approval_note',
            ]);
        });
    }
};
