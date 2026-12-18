<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void { Schema::create('assignments',function(Blueprint $t): void {
 $t->id(); $t->foreignId('organization_id')->constrained()->cascadeOnDelete(); $t->foreignId('course_id')->constrained()->cascadeOnDelete(); $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
 $t->string('title',180); $t->longText('instructions')->nullable(); $t->timestamp('due_at')->nullable(); $t->decimal('max_score',8,2)->default(100); $t->string('status',20)->default('DRAFT'); $t->timestamps(); $t->index(['organization_id','course_id','status']);
 }); }
 public function down(): void { Schema::dropIfExists('assignments'); }
};