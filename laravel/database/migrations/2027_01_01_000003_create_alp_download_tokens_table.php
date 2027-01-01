<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('alp_download_tokens')) {
            return;
        }

        Schema::create('alp_download_tokens', function (Blueprint $table) {
            $table->id();
            $table->string('token_hash', 255);
            $table->timestamp('generated_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alp_download_tokens');
    }
};
