<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('organizations', function (Blueprint $table): void {
            $table->string('organization_type', 30)->nullable()->after('slug')->index();
        });

        Schema::create('locations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('slug', 160);
            $table->string('code', 40)->nullable();
            $table->string('status', 20)->default('ACTIVE');
            $table->boolean('is_primary')->default(false);
            $table->string('email')->nullable();
            $table->string('phone', 40)->nullable();
            $table->text('address')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['organization_id', 'slug']);
            $table->unique(['organization_id', 'code']);
            $table->index(['organization_id', 'status']);
        });

        // Preserve existing organizations by assigning each one a primary legacy location.
        DB::table('organizations')->orderBy('id')->chunkById(100, function ($organizations): void {
            $timestamp = now();

            foreach ($organizations as $organization) {
                DB::table('locations')->insert([
                    'organization_id' => $organization->id,
                    'name' => $organization->name,
                    'slug' => 'main',
                    'code' => 'MAIN',
                    'status' => 'ACTIVE',
                    'is_primary' => true,
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('locations');

        Schema::table('organizations', function (Blueprint $table): void {
            $table->dropIndex(['organization_type']);
            $table->dropColumn('organization_type');
        });
    }
};
