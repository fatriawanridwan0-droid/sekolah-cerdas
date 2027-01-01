<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('school_level_contents')) {
            return;
        }
        Schema::create('school_level_contents', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sekolah_id');
            $table->string('level_code', 10);             // PAUD, TK, SD, SMP, SMA, SMK
            $table->string('image_path')->nullable();     // path WebP
            $table->string('title')->nullable();
            $table->text('body')->nullable();
            $table->string('display_target', 20)->default('semua'); // siswa | guru_staf | semua
            $table->boolean('is_active')->default(1);
            $table->timestamps();
            $table->index(['sekolah_id', 'level_code', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_level_contents');
    }
};
