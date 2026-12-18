<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void { Schema::create('assignment_submissions',function(Blueprint $t): void {
 $t->id(); $t->foreignId('assignment_id')->constrained()->cascadeOnDelete(); $t->foreignId('organization_id')->constrained()->cascadeOnDelete(); $t->foreignId('user_id')->constrained()->cascadeOnDelete();
 $t->longText('content')->nullable(); $t->string('status',20)->default('SUBMITTED'); $t->timestamp('submitted_at')->nullable(); $t->decimal('score',8,2)->nullable(); $t->text('feedback')->nullable(); $t->foreignId('graded_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamp('graded_at')->nullable(); $t->timestamps(); $t->unique(['assignment_id','user_id']); $t->index(['organization_id','status']);
 }); }
 public function down(): void { Schema::dropIfExists('assignment_submissions'); }
};