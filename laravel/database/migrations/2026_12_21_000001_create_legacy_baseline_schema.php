<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Baseline skema legacy (18 tabel domain: users, classes, grades, dst.).
 *
 * Sumber: database/sql/legacy_schema.sql (salinan database/schema.sql).
 * Idempoten: semua perintah memakai CREATE TABLE IF NOT EXISTS, jadi aman dijalankan
 * di database produksi yang sudah berisi data (tidak mengubah tabel yang ada) dan
 * di database kosong untuk instalasi sekolah baru.
 */
return new class extends Migration
{
    public function up(): void
    {
        $sql = file_get_contents(database_path('sql/legacy_schema.sql'));
        // Buang baris komentar penuh, lalu pecah per perintah (akhir baris ';').
        $sql = preg_replace('/^\s*--.*$/m', '', $sql);

        foreach (preg_split('/;[ \t]*(?:\r?\n|$)/', $sql) as $statement) {
            $statement = trim($statement);
            if ($statement !== '') {
                DB::unprepared($statement);
            }
        }
    }

    public function down(): void
    {
        // Sengaja kosong: tabel legacy berisi data sekolah dan tidak boleh dihapus lewat rollback.
    }
};
