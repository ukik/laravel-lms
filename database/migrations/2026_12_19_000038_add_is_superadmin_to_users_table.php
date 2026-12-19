<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // The is_superadmin column is already created by migration 000036.
        // Keep this historical migration as a no-op to avoid duplicate DDL.
        if (! Schema::hasColumn('users', 'is_superadmin')) {
            Schema::table('users', function ($table): void {
                $table->boolean('is_superadmin')->default(false);
            });
        }
    }

    public function down(): void
    {
        // Migration 000036 owns this column; do not remove it here.
    }
};
