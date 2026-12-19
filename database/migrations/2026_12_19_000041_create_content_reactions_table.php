<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('content_reactions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->morphs('reactable');
            $table->timestamps();
            $table->unique(
                ['organization_id', 'user_id', 'reactable_type', 'reactable_id'],
                'content_reactions_unique_user_target'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_reactions');
    }
};
