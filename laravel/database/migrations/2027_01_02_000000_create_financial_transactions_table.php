<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up(): void
    {
        if (Schema::hasTable('financial_transactions')) {
            return;
        }

        Schema::create('financial_transactions', function (Blueprint $table) {
            $table->id();
            $table->enum('type', ['pemasukan', 'pengeluaran'])->default('pemasukan');
            $table->enum('sub_type', [
                'spp',
                'uang_kelas',
                'uang_sekretaris',
                'uang_libur',
                'gaji',
                'bon',
                'alat_kamar',
                'pendingin',
                'lainnya'
            ])->nullable();
            $table->unsignedBigInteger('user_id');
            $table->unsignedInteger('student_id')->nullable();
            $table->unsignedInteger('class_id')->nullable();
            $table->unsignedInteger('jurusan_id')->nullable();
            $table->unsignedInteger('academic_year_id')->nullable();
            $table->decimal('amount', 15, 2);
            $table->string('description')->nullable();
            $table->string('note')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        // Tabel sudah dibuat oleh migration 2027_01_01_163517.
        // Migration ini hanya pengaman untuk urutan migrasi yang berbeda.
    }
};