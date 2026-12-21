<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * RBAC untuk satu sekolah per instalasi (tanpa tenant_id).
 *
 * - roles / permissions / role_permissions : definisi peran dan izin.
 * - user_roles : peran per akun, opsional dibatasi ke satu kelas (scope_type/scope_id).
 * - school_profile : identitas sekolah (satu baris, id = 1).
 *
 * `users.role` (ENUM lama) tetap dipertahankan agar middleware `role:` dan kode lama tidak rusak.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('code', 60)->unique();
            $table->string('name', 100);
            $table->string('description', 255)->nullable();
            // Urutan kewenangan: makin kecil makin tinggi (0 = super_admin).
            $table->unsignedSmallInteger('level')->default(100);
            $table->enum('data_scope', ['all', 'school', 'assigned', 'own', 'children'])->default('own');
            $table->boolean('is_system')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('code', 100)->unique();
            $table->string('name', 150);
            $table->string('module', 60);
            $table->string('description', 255)->nullable();
            // true = hanya super_admin; admin_sekolah tidak otomatis mendapatkannya.
            $table->boolean('is_super_only')->default(false);
            $table->timestamps();
            $table->index('module');
        });

        Schema::create('role_permissions', function (Blueprint $table) {
            $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
            $table->foreignId('permission_id')->constrained('permissions')->cascadeOnDelete();
            $table->primary(['role_id', 'permission_id']);
        });

        Schema::create('user_roles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
            // Pembatas opsional, mis. wali_kelas untuk kelas tertentu: scope_type='class', scope_id=<classes.id>.
            $table->string('scope_type', 30)->nullable();
            $table->unsignedBigInteger('scope_id')->nullable();
            // Kunci unik gabungan: '' untuk peran global, 'class:12' untuk peran per kelas.
            // Kolom biasa (bukan NULL) agar UNIQUE bekerja; diisi oleh PermissionService::assign().
            $table->string('scope_key', 60)->default('');
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('assigned_at')->useCurrent();
            $table->timestamp('expires_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unique(['user_id', 'role_id', 'scope_key'], 'uq_user_role_scope');
            $table->index(['user_id', 'is_active']);
        });

        Schema::create('school_profile', function (Blueprint $table) {
            // Satu sekolah per instalasi: baris tunggal dengan id = 1.
            $table->unsignedTinyInteger('id')->primary();
            $table->string('npsn', 20)->nullable()->unique();
            $table->string('name', 150);
            $table->text('address')->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('email', 190)->nullable();
            $table->string('logo_path', 255)->nullable();
            $table->string('header_path', 255)->nullable();
            $table->string('stamp_path', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_profile');
        Schema::dropIfExists('user_roles');
        Schema::dropIfExists('role_permissions');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
    }
};
