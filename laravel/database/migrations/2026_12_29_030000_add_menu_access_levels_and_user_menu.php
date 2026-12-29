<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('menus', 'required_level')) {
            Schema::table('menus', function (Blueprint $table) {
                $table->string('required_level', 20)->nullable()->after('is_active');
            });
        }

        if (! Schema::hasTable('user_menu')) {
            Schema::create('user_menu', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('menu_id')->constrained('menus')->cascadeOnDelete();
                $table->boolean('can_view')->default(true);
                $table->timestamps();
                $table->unique(['user_id', 'menu_id'], 'user_menu_unique');
                $table->index(['menu_id', 'can_view'], 'user_menu_menu_view_idx');
            });
        }

        $queueSettingsExists = DB::table('menus')->where('key_code', 'admin.queue-settings')->exists();
        if (! $queueSettingsExists) {
            DB::table('menus')->insert([
                'key_code' => 'admin.queue-settings',
                'label' => 'Antrean & OCR',
                'route_path' => '/admin/queue-settings',
                'parent_id' => null,
                'sort_order' => 55,
                'is_active' => 1,
                'required_level' => 'super_admin',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        DB::table('menus')
            ->where('key_code', 'admin.queue-settings')
            ->update(['required_level' => 'super_admin']);
        DB::table('menus')
            ->where('key_code', 'like', 'admin.%')
            ->where('key_code', '<>', 'admin.queue-settings')
            ->update(['required_level' => 'admin']);
        DB::table('menus')
            ->where('key_code', 'like', 'teacher.%')
            ->update(['required_level' => 'teacher']);
        DB::table('menus')
            ->where('key_code', 'like', 'student.%')
            ->update(['required_level' => 'student']);
    }

    public function down(): void
    {
        Schema::dropIfExists('user_menu');
        if (Schema::hasColumn('menus', 'required_level')) {
            Schema::table('menus', function (Blueprint $table) {
                $table->dropColumn('required_level');
            });
        }
    }
};
