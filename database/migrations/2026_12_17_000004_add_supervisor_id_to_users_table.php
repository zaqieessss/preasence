<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'supervisor_id')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->foreignId('supervisor_id')
                    ->nullable()
                    ->after('office_location_id')
                    ->constrained('users')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'supervisor_id')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->dropConstrainedForeignId('supervisor_id');
            });
        }
    }
};
