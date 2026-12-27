<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Kelas yang boleh mengakses buku (JSON array ID kelas atau ["all"]).
        if (Schema::hasTable('library_books') && !Schema::hasColumn('library_books', 'target_classes')) {
            Schema::table('library_books', function (Blueprint $table) {
                $table->text('target_classes')->nullable()->after('fine_enabled');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('library_books') && Schema::hasColumn('library_books', 'target_classes')) {
            Schema::table('library_books', function (Blueprint $table) {
                $table->dropColumn('target_classes');
            });
        }
    }
};
