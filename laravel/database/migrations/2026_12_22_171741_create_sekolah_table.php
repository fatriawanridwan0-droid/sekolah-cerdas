<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('sekolah', function (Blueprint $table) {
            $table->id();
            $table->string('nama_sekolah');
            $table->string('nomor_induk')->unique();
            $table->text('lokasi')->nullable();
            $table->string('tipe_sekolah');
            $table->string('kop_surat_besar')->nullable();  // path file gambar
            $table->string('kop_surat_kecil')->nullable();   // path file gambar
            $table->string('icon')->nullable();              // path file gambar
            $table->string('vancion')->nullable();           // path file gambar
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sekolah');
    }
};
