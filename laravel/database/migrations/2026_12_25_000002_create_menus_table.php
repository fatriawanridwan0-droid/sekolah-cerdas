<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Membuat tabel `menus` untuk master menu (Lapis 2/3).
     * Additive: tidak mengubah tabel yang sudah ada.
     */
    public function up(): void
    {
        if (Schema::hasTable('menus')) {
            return;
        }
        Schema::create('menus', function (Blueprint $table) {
            $table->id();
            $table->string('key_code', 100)->unique();
            $table->string('label', 150);
            $table->string('route_path', 255)->nullable();
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->foreign('parent_id')->references('id')->on('menus')->onDelete('set null');
            $table->index(['parent_id', 'sort_order']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('menus');
    }
};