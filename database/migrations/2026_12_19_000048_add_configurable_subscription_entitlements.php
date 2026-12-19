<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('subscription_plans', function (Blueprint $table): void {
            $table->json('limits')->nullable()->after('features');
            $table->boolean('is_permanent')->default(false)->after('is_active');
        });

        Schema::table('organization_subscriptions', function (Blueprint $table): void {
            $table->json('limit_overrides')->nullable()->after('change_effective_at');
            $table->json('feature_overrides')->nullable()->after('limit_overrides');
        });
    }

    public function down(): void
    {
        Schema::table('organization_subscriptions', function (Blueprint $table): void {
            $table->dropColumn(['limit_overrides', 'feature_overrides']);
        });
        Schema::table('subscription_plans', function (Blueprint $table): void {
            $table->dropColumn(['limits', 'is_permanent']);
        });
    }
};
