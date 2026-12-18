<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void { Schema::create('assessment_questions',function(Blueprint $t): void {
 $t->id(); $t->foreignId('assessment_id')->constrained()->cascadeOnDelete(); $t->text('question_text'); $t->string('question_type',30); $t->json('options')->nullable(); $t->json('correct_answer')->nullable(); $t->text('explanation')->nullable(); $t->decimal('points',8,2)->default(1); $t->unsignedInteger('position')->default(0); $t->timestamps(); $t->index(['assessment_id','position']);
 }); }
 public function down(): void { Schema::dropIfExists('assessment_questions'); }
};