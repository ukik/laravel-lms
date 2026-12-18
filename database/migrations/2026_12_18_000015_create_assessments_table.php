<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void { Schema::create('assessments',function(Blueprint $t): void {
 $t->id(); $t->foreignId('organization_id')->constrained()->cascadeOnDelete(); $t->foreignId('course_id')->constrained()->cascadeOnDelete(); $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
 $t->string('title',180); $t->text('description')->nullable(); $t->string('type',20)->default('QUIZ'); $t->string('status',20)->default('DRAFT');
 $t->unsignedSmallInteger('time_limit_minutes')->nullable(); $t->unsignedSmallInteger('max_attempts')->default(1); $t->timestamp('available_from')->nullable(); $t->timestamp('available_until')->nullable(); $t->timestamps(); $t->index(['organization_id','course_id','status']);
 }); }
 public function down(): void { Schema::dropIfExists('assessments'); }
};