<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migrasi bawaan Laravel yang disesuaikan.
 *
 * Tabel `users` dan `password_reset_tokens` TIDAK dibuat di sini lagi: keduanya
 * memakai skema legacy (identifier, full_name, password_hash, user_id, token_hash)
 * dan dibuat oleh migrasi baseline `2026_12_21_000001_create_legacy_baseline_schema`.
 * Versi bawaan Laravel (name/email/password) bertabrakan dengan skema legacy.
 *
 * Hanya tabel `sessions` (SESSION_DRIVER=database) yang dibuat di sini.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('sessions')) {
            Schema::create('sessions', function (Blueprint $table) {
                $table->string('id')->primary();
                $table->foreignId('user_id')->nullable()->index();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->longText('payload');
                $table->integer('last_activity')->index();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
    }
};
