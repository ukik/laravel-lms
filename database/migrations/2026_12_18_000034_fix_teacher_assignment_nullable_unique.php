<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        $hasDuplicates = DB::table('teacher_assignments')
            ->select('organization_id', 'academic_year_id', 'teacher_id', 'subject_id', 'classroom_id')
            ->selectRaw('COALESCE(academic_term_id, 0) as academic_term_key')
            ->groupBy('organization_id', 'academic_year_id', 'teacher_id', 'subject_id', 'classroom_id')
            ->groupByRaw('COALESCE(academic_term_id, 0)')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($hasDuplicates) {
            throw new RuntimeException(
                'Duplicate teacher assignments exist. Resolve duplicates before applying the nullable-term unique constraint.'
            );
        }

        Schema::table('teacher_assignments', function (Blueprint $table): void {
            $table->unsignedBigInteger('academic_term_key')
                ->storedAs('COALESCE(academic_term_id, 0)')
                ->after('academic_term_id');

            $table->dropUnique('teacher_assignment_unique');

            $table->unique([
                'organization_id',
                'academic_year_id',
                'academic_term_key',
                'teacher_id',
                'subject_id',
                'classroom_id',
            ], 'teacher_assignment_unique');
        });
    }

    public function down(): void
    {
        Schema::table('teacher_assignments', function (Blueprint $table): void {
            $table->dropUnique('teacher_assignment_unique');
            $table->dropColumn('academic_term_key');

            $table->unique([
                'organization_id',
                'academic_year_id',
                'academic_term_id',
                'teacher_id',
                'subject_id',
                'classroom_id',
            ], 'teacher_assignment_unique');
        });
    }
};
