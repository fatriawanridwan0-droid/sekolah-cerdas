<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Menambahkan kolom `code` dan `group_level` ke tabel `groups`
     * yang sudah ada (additive, backward-compatible).
     */
    public function up(): void
    {
        if (! Schema::hasTable('groups')) {
            return;
        }
        Schema::table('groups', function (Blueprint $table) {
            if (! Schema::hasColumn('groups', 'code')) {
                $table->string('code', 50)->nullable()->unique()->after('id');
            }
            if (! Schema::hasColumn('groups', 'group_level')) {
                $table->string('group_level', 20)->default('user_biasa')->after('nama');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('groups')) {
            return;
        }
        Schema::table('groups', function (Blueprint $table) {
            if (Schema::hasColumn('groups', 'code')) {
                $table->dropUnique(['code']);
                $table->dropColumn('code');
            }
            if (Schema::hasColumn('groups', 'group_level')) {
                $table->dropColumn('group_level');
            }
        });
    }
};