<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('alp_files')) {
            return;
        }

        Schema::create('alp_files', function (Blueprint $table) {
            $table->id();
            $table->enum('category', ['assessment', 'laporan', 'printout']);
            $table->string('filename', 255);
            $table->string('display_name', 150);
            $table->string('slug', 150)->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['category', 'filename']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alp_files');
    }
};
