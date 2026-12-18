<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('organization_subscriptions', function (Blueprint $table): void {
            $table->foreignId('scheduled_plan_id')->nullable()->after('subscription_plan_id')
                ->constrained('subscription_plans')->restrictOnDelete();
            $table->timestamp('change_effective_at')->nullable()->after('cancelled_at');
            $table->index(['status', 'ends_at']);
            $table->index(['status', 'change_effective_at']);
        });
    }

    public function down(): void
    {
        Schema::table('organization_subscriptions', function (Blueprint $table): void {
            $table->dropForeign(['scheduled_plan_id']);
            $table->dropIndex(['status', 'ends_at']);
            $table->dropIndex(['status', 'change_effective_at']);
            $table->dropColumn(['scheduled_plan_id', 'change_effective_at']);
        });
    }
};
