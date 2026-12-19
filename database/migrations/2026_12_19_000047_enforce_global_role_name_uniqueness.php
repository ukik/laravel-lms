<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('roles', function (Blueprint $table): void {
            $table->string('global_name', 60)->nullable()->after('name');
        });

        DB::table('roles')
            ->where('scope', 'GLOBAL')
            ->update(['global_name' => DB::raw('name')]);

        Schema::table('roles', function (Blueprint $table): void {
            $table->unique('global_name');
        });
    }

    public function down(): void
    {
        Schema::table('roles', function (Blueprint $table): void {
            $table->dropUnique(['global_name']);
            $table->dropColumn('global_name');
        });
    }
};
