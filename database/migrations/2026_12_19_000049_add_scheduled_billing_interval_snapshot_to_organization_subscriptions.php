<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('organization_subscriptions', function (Blueprint $table): void {
            $table->unsignedInteger('scheduled_billing_interval_days')->nullable()->after('change_effective_at');
        });
    }

    public function down(): void
    {
        Schema::table('organization_subscriptions', function (Blueprint $table): void {
            $table->dropColumn('scheduled_billing_interval_days');
        });
    }
};
