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
        $cols = collect(Schema::getColumnListing('sekolah'));
        Schema::table('sekolah', function (Blueprint $table) use ($cols) {
            if (! $cols->contains('debug_mode')) {
                $table->boolean('debug_mode')->default(0)->after('is_active');
            }
            if (! $cols->contains('background_path')) {
                $table->string('background_path')->nullable()->after('vancion');
            }
            if (! $cols->contains('background_levels')) {
                $table->string('background_levels')->nullable()->after('background_path');
            }
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('sekolah')) {
            $cols = collect(Schema::getColumnListing('sekolah'));
            Schema::table('sekolah', function (Blueprint $table) use ($cols) {
                foreach (['background_levels', 'background_path', 'debug_mode'] as $col) {
                    if ($cols->contains($col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
