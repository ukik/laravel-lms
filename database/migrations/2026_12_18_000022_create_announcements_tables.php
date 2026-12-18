<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('announcements',function(Blueprint $t): void {
   $t->id(); $t->foreignId('organization_id')->constrained()->cascadeOnDelete(); $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $t->foreignId('classroom_id')->nullable()->constrained()->cascadeOnDelete(); $t->string('title',180); $t->longText('body'); $t->string('audience',20)->default('ALL'); $t->string('status',20)->default('DRAFT'); $t->timestamp('published_at')->nullable(); $t->timestamp('expires_at')->nullable(); $t->timestamps(); $t->index(['organization_id','status','published_at']);
  });
  Schema::create('announcement_reads',function(Blueprint $t): void {
   $t->id(); $t->foreignId('announcement_id')->constrained()->cascadeOnDelete(); $t->foreignId('user_id')->constrained()->cascadeOnDelete(); $t->timestamp('read_at')->nullable(); $t->timestamps(); $t->unique(['announcement_id','user_id']);
  });
 }
 public function down(): void { Schema::dropIfExists('announcement_reads'); Schema::dropIfExists('announcements'); }
};