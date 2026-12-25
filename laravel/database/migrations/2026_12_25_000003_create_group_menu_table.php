<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Membuat tabel pivot `group_menu` untuk relasi grup ↔ menu (Lapis 2/3).
     * Additive: tidak mengubah tabel yang sudah ada.
     */
    public function up(): void
    {
        if (Schema::hasTable('group_menu')) {
            return;
        }
        Schema::create('group_menu', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('group_id');
            $table->unsignedBigInteger('menu_id');
            $table->boolean('can_view')->default(true);
            $table->timestamps();

            $table->foreign('group_id')->references('id')->on('groups')->onDelete('cascade');
            $table->foreign('menu_id')->references('id')->on('menus')->onDelete('cascade');
            $table->unique(['group_id', 'menu_id']);
            $table->index(['group_id', 'menu_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('group_menu');
    }
};