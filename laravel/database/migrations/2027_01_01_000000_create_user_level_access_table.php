<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('user_level_access')) {
            return;
        }

        Schema::create('user_level_access', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('level_id')->nullable()->constrained('levels')->cascadeOnDelete();
            $table->string('access_type', 30)->default('staff');
            $table->boolean('all_levels')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['user_id', 'level_id']);
            $table->index(['user_id', 'is_active', 'all_levels']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_level_access');
    }
};
