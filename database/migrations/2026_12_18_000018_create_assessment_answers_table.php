<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void { Schema::create('assessment_answers',function(Blueprint $t): void {
 $t->id(); $t->foreignId('assessment_attempt_id')->constrained()->cascadeOnDelete(); $t->foreignId('assessment_question_id')->constrained()->cascadeOnDelete(); $t->json('answer')->nullable(); $t->boolean('is_correct')->nullable(); $t->decimal('earned_points',8,2)->default(0); $t->timestamp('graded_at')->nullable(); $t->timestamps(); $t->unique(['assessment_attempt_id','assessment_question_id']);
 }); }
 public function down(): void { Schema::dropIfExists('assessment_answers'); }
};