<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('student_guardians', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('guardian_id')->constrained('users')->restrictOnDelete();
            $table->string('relationship', 40)->default('GUARDIAN');
            $table->boolean('is_primary')->default(false);
            $table->string('status', 20)->default('ACTIVE');
            $table->timestamps();
            $table->unique(
                ['organization_id', 'student_id', 'guardian_id'],
                'student_guardian_unique'
            );
            $table->index(['organization_id', 'guardian_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_guardians');
    }
};
