<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('levels')) {
            return;
        }

        DB::statement("ALTER TABLE `levels` MODIFY COLUMN `code` ENUM('PAUD','TK','SD','SMP','SMA','SMK') NOT NULL");

        $levels = [
            ['code' => 'PAUD', 'name' => 'Pendidikan Anak Usia Dini'],
            ['code' => 'TK', 'name' => 'Taman Kanak-Kanak'],
            ['code' => 'SD', 'name' => 'Sekolah Dasar'],
            ['code' => 'SMP', 'name' => 'Sekolah Menengah Pertama'],
            ['code' => 'SMA', 'name' => 'Sekolah Menengah Atas'],
            ['code' => 'SMK', 'name' => 'Sekolah Menengah Kejuruan'],
        ];

        foreach ($levels as $level) {
            DB::table('levels')->updateOrInsert(
                ['code' => $level['code']],
                ['name' => $level['name']]
            );
        }
    }

    public function down(): void
    {
        // Data level tidak dihapus agar tidak merusak kelas dan pengguna yang sudah memakai level.
    }
};
