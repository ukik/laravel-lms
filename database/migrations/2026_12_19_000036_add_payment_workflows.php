<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->boolean('is_superadmin')->default(false)->after('password');
        });

        Schema::table('payments', function (Blueprint $table): void {
            $table->string('payment_method', 20)->nullable()->after('gateway');
            $table->string('proof_path')->nullable();
            $table->string('transfer_reference')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->after('submitted_at')->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->index(['payment_method', 'status']);
        });

        Schema::create('payment_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('payment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event', 60);
            $table->json('notes')->nullable();
            $table->timestamps();
            $table->index(['payment_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_events');

        Schema::table('payments', function (Blueprint $table): void {
            $table->dropIndex(['payment_method', 'status']);
            $table->dropConstrainedForeignId('reviewed_by');
            $table->dropColumn([
                'payment_method', 'proof_path', 'transfer_reference',
                'submitted_at', 'reviewed_at', 'rejection_reason',
            ]);
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('is_superadmin');
        });
    }
};
