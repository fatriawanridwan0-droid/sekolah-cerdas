<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('sekolah')) {
            return;
        }

        Schema::table('sekolah', function (Blueprint $table) {
            foreach (['kop_surat_besar_levels', 'kop_surat_kecil_levels', 'icon_levels', 'vancion_levels'] as $column) {
                if (! Schema::hasColumn('sekolah', $column)) {
                    $table->string($column)->nullable();
                }
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('sekolah')) {
            return;
        }

        Schema::table('sekolah', function (Blueprint $table) {
            foreach (['kop_surat_besar_levels', 'kop_surat_kecil_levels', 'icon_levels', 'vancion_levels'] as $column) {
                if (Schema::hasColumn('sekolah', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
