<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void { Schema::create('course_enrollments', function(Blueprint $table): void {
  $table->id(); $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
  $table->foreignId('course_id')->constrained()->cascadeOnDelete(); $table->foreignId('user_id')->constrained()->cascadeOnDelete();
  $table->string('status',20)->default('ACTIVE'); $table->timestamp('enrolled_at')->nullable(); $table->timestamp('completed_at')->nullable();
  $table->timestamps(); $table->unique(['course_id','user_id']); $table->index(['organization_id','user_id','status']);
 }); }
 public function down(): void { Schema::dropIfExists('course_enrollments'); }
};