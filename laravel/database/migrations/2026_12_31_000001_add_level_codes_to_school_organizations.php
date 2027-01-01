<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('school_organizations')) {
            return;
        }

        Schema::table('school_organizations', function (Blueprint $table) {
            if (! Schema::hasColumn('school_organizations', 'level_codes')) {
                $table->string('level_codes')->nullable();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('school_organizations')) {
            return;
        }

        Schema::table('school_organizations', function (Blueprint $table) {
            if (Schema::hasColumn('school_organizations', 'level_codes')) {
                $table->dropColumn('level_codes');
            }
        });
    }
};
