<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table): void {
            $table->foreignId('teacher_assignment_id')
                ->nullable()
                ->after('created_by')
                ->constrained('teacher_assignments')
                ->nullOnDelete();

            $table->index(['organization_id', 'teacher_assignment_id'], 'courses_teacher_assignment_idx');
        });
    }

    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table): void {
            $table->dropIndex('courses_teacher_assignment_idx');
            $table->dropConstrainedForeignId('teacher_assignment_id');
        });
    }
};
