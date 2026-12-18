<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'supervisor_name')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->string('supervisor_name', 120)
                    ->nullable()
                    ->after('supervisor_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'supervisor_name')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->dropColumn('supervisor_name');
            });
        }
    }
};
