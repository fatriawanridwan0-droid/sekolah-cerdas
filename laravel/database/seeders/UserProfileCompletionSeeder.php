<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeder idempoten untuk melengkapi detail akun & profil seluruh pengguna:
 * role RBAC, tipe akun, profesi, person/student/staff profile, dan daftar siswa.
 *
 * Aman dijalankan berulang; hanya mengisi baris/kolom yang belum ada.
 * Jalankan: php artisan db:seed --class=UserProfileCompletionSeeder --force
 */
class UserProfileCompletionSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $professions = DB::table('professions')->pluck('id', 'code');
        $accountTypes = DB::table('account_types')->pluck('id', 'code');
        $roles = DB::table('roles')->pluck('id', 'code');

        $adminId = DB::table('users')->where('identifier', 'ADMIN001')->value('id')
            ?? DB::table('users')->where('role', 'admin')->value('id');

        $firstClassId = DB::table('classes')->orderBy('id')->value('id');

        $users = DB::table('users')->orderBy('id')->get();

        foreach ($users as $user) {
            // 1. Role RBAC (user_roles) — fallback dari role legacy.
            $hasRole = DB::table('user_roles')->where('user_id', $user->id)->exists();
            if (! $hasRole) {
                $roleCode = match ($user->role) {
                    'admin' => 'admin_sekolah',
                    'teacher' => 'guru',
                    'student' => 'siswa',
                    'parent' => 'orang_tua',
                    default => null,
                };
                if ($roleCode && isset($roles[$roleCode])) {
                    DB::table('user_roles')->insert([
                        'user_id' => $user->id,
                        'role_id' => $roles[$roleCode],
                        'assigned_by' => $adminId,
                        'assigned_at' => $now,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }

            // 2. Tipe akun utama.
            $accountCode = match ($user->role) {
                'admin', 'teacher' => 'pegawai',
                'student' => 'siswa',
                'parent' => 'orang_tua',
                default => 'eksternal',
            };
            $hasAccountType = DB::table('user_account_types')->where('user_id', $user->id)->exists();
            if (! $hasAccountType && isset($accountTypes[$accountCode])) {
                DB::table('user_account_types')->insert([
                    'user_id' => $user->id,
                    'account_type_id' => $accountTypes[$accountCode],
                    'is_primary' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            // 3. Profesi.
            $professionCode = match ($user->role) {
                'admin' => 'administrator_sistem',
                'teacher' => 'guru',
                'student' => 'siswa',
                'parent' => 'orang_tua',
                default => null,
            };
            $hasProfession = DB::table('user_professions')->where('user_id', $user->id)->exists();
            if (! $hasProfession && $professionCode && isset($professions[$professionCode])) {
                DB::table('user_professions')->insert([
                    'user_id' => $user->id,
                    'profession_id' => $professions[$professionCode],
                    'started_at' => $user->created_at ? date('Y-m-d', strtotime((string) $user->created_at)) : null,
                    'is_active' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            // 4. Person profile (jika ada user baru tanpa baris profil).
            $hasPerson = DB::table('person_profiles')->where('user_id', $user->id)->exists();
            if (! $hasPerson) {
                DB::table('person_profiles')->insert([
                    'user_id' => $user->id,
                    'gender' => null,
                    'citizenship' => 'WNI',
                    'notes' => 'Profil dasar dilengkapi otomatis.',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            // 5. Student profile & daftar siswa (registry).
            if ($user->role === 'student') {
                $hasStudentProfile = DB::table('student_profiles')->where('user_id', $user->id)->exists();
                if (! $hasStudentProfile) {
                    DB::table('student_profiles')->insert([
                        'user_id' => $user->id,
                        'entry_year' => (int) date('Y'),
                        'status' => 'aktif',
                        'notes' => 'Profil siswa dilengkapi otomatis.',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }

                // Lengkapi catatan siswa yang masih kosong saja.
                DB::table('student_profiles')
                    ->where('user_id', $user->id)
                    ->where(function ($q) {
                        $q->whereNull('notes')->orWhere('notes', '');
                    })
                    ->update(['notes' => 'Siswa demo', 'updated_at' => $now]);

                $classId = $user->class_id ?: $firstClassId;
                // Siswa uji tanpa kelas: arahkan ke kelas 11A bila tersedia.
                if (! $user->class_id && $user->identifier === 'SISWA101') {
                    $classId = DB::table('classes')->where('name', '11A')->value('id') ?: $firstClassId;
                }
                if (! $user->class_id && $classId) {
                    DB::table('users')->where('id', $user->id)->update([
                        'class_id' => $classId,
                        'updated_at' => $now,
                    ]);
                    $user->class_id = $classId;
                }

                $hasRegistry = DB::table('student_registry')->where('claimed_user_id', $user->id)->exists();
                if (! $hasRegistry && $classId) {
                    $registryByNumber = DB::table('student_registry')->where('student_number', $user->identifier)->first();
                    if ($registryByNumber) {
                        DB::table('student_registry')->where('id', $registryByNumber->id)->update([
                            'full_name' => $user->full_name,
                            'class_id' => $classId,
                            'email' => $user->email,
                            'claimed_user_id' => $user->id,
                            'is_claimed' => 1,
                        ]);
                    } else {
                        DB::table('student_registry')->insert([
                            'student_number' => $user->identifier,
                            'full_name' => $user->full_name,
                            'class_id' => $classId,
                            'email' => $user->email,
                            'claimed_user_id' => $user->id,
                            'is_claimed' => 1,
                            'created_by' => $adminId,
                            'created_at' => $now,
                        ]);
                    }
                }
            }

            // 6. Staff profile untuk admin/guru yang belum punya.
            if (in_array($user->role, ['admin', 'teacher'], true)) {
                $hasStaffProfile = DB::table('staff_profiles')->where('user_id', $user->id)->exists();
                if (! $hasStaffProfile) {
                    DB::table('staff_profiles')->insert([
                        'user_id' => $user->id,
                        'staff_category' => 'non_asn',
                        'notes' => 'Profil pegawai dilengkapi otomatis.',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }

        if ($this->command) {
            $this->command->info('Profil dan detail seluruh pengguna telah dilengkapi.');
        }
    }
}
