<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('course_discussion_reports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('discussion_id')->constrained('course_discussions')->cascadeOnDelete();
            $table->string('target_type', 20)->default('DISCUSSION');
            $table->unsignedBigInteger('target_id');
            $table->text('target_content');
            $table->string('open_report_key', 64)->nullable();
            $table->foreignId('reply_id')->nullable()->constrained('course_discussion_replies')->nullOnDelete();
            $table->foreignId('reporter_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reason', 30);
            $table->text('details')->nullable();
            $table->string('status', 20)->default('OPEN');
            $table->text('resolution_note')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->index(['organization_id', 'status', 'created_at']);
            $table->index(['discussion_id', 'reply_id']);
            $table->index(['target_type', 'target_id']);
            $table->index(['reporter_id', 'status']);
            $table->unique(['organization_id', 'reporter_id', 'open_report_key'], 'discussion_reports_unique_open_target');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('course_discussion_reports');
    }
};