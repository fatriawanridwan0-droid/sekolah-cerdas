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

            // Indexes for performance
            $table->index('user_id');
            $table->index('student_id');
            $table->index('class_id');
            $table->index('jurusan_id');
            $table->index('academic_year_id');
            $table->index('type');
            $table->index('sub_type');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists('financial_transactions');
    }
};
