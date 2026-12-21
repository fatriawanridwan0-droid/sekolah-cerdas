<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class Fase3AuthSeeder extends Seeder
{
    // Seeder idempoten: aman dijalankan berulang tanpa membuat data ganda.
    public function run(): void
    {
        $now = now();

        foreach ([
            ['code' => 'pegawai', 'name' => 'Pegawai'],
            ['code' => 'siswa', 'name' => 'Siswa'],
            ['code' => 'orang_tua', 'name' => 'Orang Tua/Wali'],
            ['code' => 'eksternal', 'name' => 'Pengguna Eksternal'],
        ] as $row) {
            DB::table('account_types')->updateOrInsert(['code' => $row['code']], ['name' => $row['name'], 'updated_at' => $now]);
        }

        foreach ([
            'guru' => 'Guru', 'guru_bk' => 'Guru BK', 'kepala_sekolah' => 'Kepala Sekolah',
            'wakil_kepala_sekolah' => 'Wakil Kepala Sekolah', 'tenaga_kependidikan' => 'Tenaga Kependidikan',
            'operator' => 'Operator', 'bendahara' => 'Bendahara', 'pustakawan' => 'Pustakawan',
            'laboran' => 'Laboran', 'administrator_sistem' => 'Administrator Sistem',
            'siswa' => 'Siswa', 'orang_tua' => 'Orang Tua/Wali',
        ] as $code => $name) {
            DB::table('professions')->updateOrInsert(['code' => $code], ['name' => $name, 'is_active' => true, 'updated_at' => $now]);
        }

        $roles = [
            ['code' => 'super_admin', 'name' => 'Super Admin', 'level' => 100, 'data_scope' => 'all', 'is_system' => true],
            ['code' => 'admin_sekolah', 'name' => 'Admin Sekolah', 'level' => 90, 'data_scope' => 'school', 'is_system' => true],
            ['code' => 'kepala_sekolah', 'name' => 'Kepala Sekolah', 'level' => 80, 'data_scope' => 'school', 'is_system' => true],
            ['code' => 'wakil_kepala_sekolah', 'name' => 'Wakil Kepala Sekolah', 'level' => 75, 'data_scope' => 'school', 'is_system' => false],
            ['code' => 'guru', 'name' => 'Guru', 'level' => 50, 'data_scope' => 'assigned', 'is_system' => true],
            ['code' => 'wali_kelas', 'name' => 'Wali Kelas', 'level' => 55, 'data_scope' => 'assigned', 'is_system' => false],
            ['code' => 'guru_bk', 'name' => 'Guru BK', 'level' => 50, 'data_scope' => 'assigned', 'is_system' => false],
            ['code' => 'tenaga_kependidikan', 'name' => 'Tenaga Kependidikan', 'level' => 40, 'data_scope' => 'position', 'is_system' => false],
            ['code' => 'operator', 'name' => 'Operator', 'level' => 40, 'data_scope' => 'school', 'is_system' => false],
            ['code' => 'bendahara', 'name' => 'Bendahara', 'level' => 45, 'data_scope' => 'school', 'is_system' => false],
            ['code' => 'pustakawan', 'name' => 'Pustakawan', 'level' => 40, 'data_scope' => 'position', 'is_system' => false],
            ['code' => 'laboran', 'name' => 'Laboran', 'level' => 40, 'data_scope' => 'position', 'is_system' => false],
            ['code' => 'siswa', 'name' => 'Siswa', 'level' => 10, 'data_scope' => 'own', 'is_system' => true],
            ['code' => 'orang_tua', 'name' => 'Orang Tua/Wali', 'level' => 10, 'data_scope' => 'children', 'is_system' => true],
        ];
        foreach ($roles as $row) {
            DB::table('roles')->updateOrInsert(['code' => $row['code']], [
                'name' => $row['name'], 'level' => $row['level'], 'data_scope' => $row['data_scope'],
                'is_system' => $row['is_system'], 'is_active' => true, 'is_super' => $row['code'] === 'super_admin',
                'updated_at' => $now,
            ]);
        }

        foreach ([
            ['code' => 'admin.access', 'name' => 'Akses modul admin', 'module' => 'admin', 'super_only' => false],
            ['code' => 'teacher.access', 'name' => 'Akses modul guru', 'module' => 'teacher', 'super_only' => false],
            ['code' => 'student.access', 'name' => 'Akses modul siswa', 'module' => 'student', 'super_only' => false],
            ['code' => 'system.roles.manage', 'name' => 'Kelola role & permission', 'module' => 'system', 'super_only' => true],
            ['code' => 'system.settings.manage', 'name' => 'Kelola konfigurasi inti', 'module' => 'system', 'super_only' => true],
            ['code' => 'system.schools.manage', 'name' => 'Kelola sekolah', 'module' => 'system', 'super_only' => true],
        ] as $row) {
            DB::table('permissions')->updateOrInsert(['code' => $row['code']], [
                'name' => $row['name'], 'module' => $row['module'], 'is_super_only' => $row['super_only'], 'updated_at' => $now,
            ]);
        }

        $roleIds = DB::table('roles')->pluck('id', 'code');
        $permissionIds = DB::table('permissions')->pluck('id', 'code');
        $grant = function (string $role, array $permissions) use ($roleIds, $permissionIds, $now) {
            foreach ($permissions as $permission) {
                DB::table('role_permissions')->updateOrInsert(
                    ['role_id' => $roleIds[$role], 'permission_id' => $permissionIds[$permission]],
                    ['updated_at' => $now]
                );
            }
        };
        $grant('super_admin', $permissionIds->keys()->all());
        $grant('admin_sekolah', ['admin.access', 'teacher.access', 'student.access']);
        $grant('guru', ['teacher.access']);
        $grant('wali_kelas', ['teacher.access']);
        $grant('guru_bk', ['teacher.access']);
        $grant('siswa', ['student.access']);

        // Pemetaan akun lama (1033 akun) tanpa mengubah tabel users.
        $accountTypeIds = DB::table('account_types')->pluck('id', 'code');
        $professionIds = DB::table('professions')->pluck('id', 'code');
        $superAdminId = (int) DB::table('users')->where('identifier', 'ADMIN001')->value('id');
        $homeroomIds = DB::table('classes')->whereNotNull('homeroom_teacher_id')->distinct()
            ->pluck('homeroom_teacher_id')->map(fn ($v) => (int) $v)->flip();

        DB::table('users')->select('id', 'role')->orderBy('id')->chunk(500, function ($users) use ($now, $accountTypeIds, $professionIds, $roleIds, $superAdminId, $homeroomIds) {
            foreach ($users as $user) {
                $accountType = $user->role === 'student' ? 'siswa' : 'pegawai';
                DB::table('user_account_types')->updateOrInsert(
                    ['user_id' => $user->id, 'account_type_id' => $accountTypeIds[$accountType]],
                    ['is_primary' => true, 'updated_at' => $now]
                );
                $profession = match ($user->role) {
                    'admin' => 'administrator_sistem',
                    'teacher' => 'guru',
                    default => 'siswa',
                };
                DB::table('user_professions')->updateOrInsert(
                    ['user_id' => $user->id, 'profession_id' => $professionIds[$profession]],
                    ['is_active' => true, 'updated_at' => $now]
                );
                $roleCodes = match ($user->role) {
                    'admin' => ((int) $user->id === $superAdminId) ? ['super_admin'] : ['admin_sekolah'],
                    'teacher' => $homeroomIds->has((int) $user->id) ? ['guru', 'wali_kelas'] : ['guru'],
                    default => ['siswa'],
                };
                foreach ($roleCodes as $roleCode) {
                    DB::table('user_roles')->updateOrInsert(
                        ['user_id' => $user->id, 'role_id' => $roleIds[$roleCode]],
                        ['assigned_by' => $superAdminId, 'assigned_at' => $now, 'updated_at' => $now]
                    );
                }
            }
        });
    }
}
