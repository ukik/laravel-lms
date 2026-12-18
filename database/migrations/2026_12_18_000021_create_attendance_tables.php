<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('attendance_sessions',function(Blueprint $t): void {
   $t->id(); $t->foreignId('organization_id')->constrained()->cascadeOnDelete(); $t->foreignId('classroom_id')->constrained()->cascadeOnDelete(); $t->foreignId('academic_year_id')->nullable()->constrained()->nullOnDelete(); $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $t->string('title',160); $t->date('attendance_date'); $t->timestamps(); $t->unique(['classroom_id','attendance_date','title']); $t->index(['organization_id','attendance_date']);
  });
  Schema::create('attendance_records',function(Blueprint $t): void {
   $t->id(); $t->foreignId('attendance_session_id')->constrained()->cascadeOnDelete(); $t->foreignId('student_id')->constrained('users')->cascadeOnDelete(); $t->string('status',20)->default('PRESENT'); $t->text('note')->nullable(); $t->foreignId('marked_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps(); $t->unique(['attendance_session_id','student_id']); $t->index(['student_id','status']);
  });
 }
 public function down(): void { Schema::dropIfExists('attendance_records'); Schema::dropIfExists('attendance_sessions'); }
};