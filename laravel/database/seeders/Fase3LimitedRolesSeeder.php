<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Role terbatas siap pakai untuk membatasi akses per pengguna.
 *
 * Aturan seeder ini:
 * - Membuat role baru HANYA bila belum ada (aman dijalankan berulang).
 * - Izin awal diberikan sekali saat role dibuat; sesudah itu setelan diubah manual
 *   lewat /admin/roles (Edit). Menjalankan ulang seeder tidak menimpa perubahan manual.
 * - Tidak mengubah role bawaan lain (guru, wali_kelas, guru_bk, siswa) sama sekali.
 *
 * Jalankan setelah Fase3PermissionMatrixSeeder:
 *   php artisan db:seed --class=Fase3LimitedRolesSeeder --force
 */
class Fase3LimitedRolesSeeder extends Seeder
{
    public const ROLES = [
        'guru_absensi' => [
            'name' => 'Guru Absensi',
            'level' => 45,
            'data_scope' => 'assigned',
            'permissions' => ['teacher.access', 'attendance.view', 'attendance.create', 'attendance.update'],
        ],
        'guru_tugas' => [
            'name' => 'Guru Tugas',
            'level' => 45,
            'data_scope' => 'assigned',
            'permissions' => ['teacher.access', 'assignments.view', 'assignments.create', 'assignments.update', 'assignments.delete', 'submissions.grade'],
        ],
        'guru_nilai' => [
            'name' => 'Guru Nilai',
            'level' => 45,
            'data_scope' => 'assigned',
            'permissions' => ['teacher.access', 'grades.view', 'grades.create', 'grades.update'],
        ],
        'siswa_tugas' => [
            'name' => 'Siswa Tugas',
            'level' => 9,
            'data_scope' => 'own',
            'permissions' => ['student.access', 'assignments.view', 'assignments.submit'],
        ],
        'siswa_rapor' => [
            'name' => 'Siswa Rapor',
            'level' => 9,
            'data_scope' => 'own',
            'permissions' => ['student.access', 'grades.view', 'report_cards.view', 'report_cards.export_pdf'],
        ],
    ];

    public function run(): void
    {
        $now = now();
        $permissionIds = DB::table('permissions')->pluck('id', 'code');

        foreach (self::ROLES as $code => $definition) {
            // Role yang sudah ada (mungkin sudah diubah manual) tidak disentuh.
            if (DB::table('roles')->where('code', $code)->exists()) {
                continue;
            }

            $roleId = DB::table('roles')->insertGetId([
                'code' => $code,
                'name' => $definition['name'],
                'description' => 'Role terbatas; izin dapat diubah manual di /admin/roles.',
                'level' => $definition['level'],
                'data_scope' => $definition['data_scope'],
                'is_system' => false,
                'is_active' => true,
                'is_super' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            foreach ($definition['permissions'] as $permissionCode) {
                if (! isset($permissionIds[$permissionCode])) {
                    continue;
                }
                DB::table('role_permissions')->insertOrIgnore([
                    'role_id' => $roleId,
                    'permission_id' => $permissionIds[$permissionCode],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }
}
