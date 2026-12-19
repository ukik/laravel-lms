<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('permissions', function (Blueprint $table): void {
            $table->dropUnique(['name']);
            $table->string('scope', 20)->default('ORGANIZATION')->after('id');
            $table->unique(['scope', 'name']);
        });

        Schema::table('roles', function (Blueprint $table): void {
            $table->dropUnique(['organization_id', 'name']);
            $table->dropForeign(['organization_id']);
            $table->unsignedBigInteger('organization_id')->nullable()->change();
            $table->string('scope', 20)->default('ORGANIZATION')->after('organization_id');
            $table->unique(['scope', 'organization_id', 'name']);
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();
        });

        Schema::create('global_role_user', function (Blueprint $table): void {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
            $table->timestamps();
            $table->primary(['user_id', 'role_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('global_role_user');

        DB::table('roles')->where('scope', 'GLOBAL')->delete();
        DB::table('permissions')->where('scope', 'GLOBAL')->delete();

        Schema::table('roles', function (Blueprint $table): void {
            $table->dropForeign(['organization_id']);
            $table->dropUnique(['scope', 'organization_id', 'name']);
            $table->dropColumn('scope');
            $table->unsignedBigInteger('organization_id')->nullable(false)->change();
            $table->unique(['organization_id', 'name']);
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();
        });

        Schema::table('permissions', function (Blueprint $table): void {
            $table->dropUnique(['scope', 'name']);
            $table->dropColumn('scope');
            $table->unique('name');
        });
    }
};
