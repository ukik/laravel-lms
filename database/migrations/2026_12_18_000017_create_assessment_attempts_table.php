<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void { Schema::create('assessment_attempts',function(Blueprint $t): void {
 $t->id(); $t->foreignId('assessment_id')->constrained()->cascadeOnDelete(); $t->foreignId('organization_id')->constrained()->cascadeOnDelete(); $t->foreignId('user_id')->constrained()->cascadeOnDelete(); $t->unsignedSmallInteger('attempt_number'); $t->string('status',20)->default('IN_PROGRESS'); $t->timestamp('started_at')->nullable(); $t->timestamp('submitted_at')->nullable(); $t->decimal('score',8,2)->default(0); $t->decimal('max_score',8,2)->default(0); $t->timestamps(); $t->unique(['assessment_id','user_id','attempt_number']); $t->index(['organization_id','user_id','status']);
 }); }
 public function down(): void { Schema::dropIfExists('assessment_attempts'); }
};