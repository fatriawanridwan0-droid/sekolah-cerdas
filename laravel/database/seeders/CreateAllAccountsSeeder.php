<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class CreateAllAccountsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run(): void
    {
        // Define all accounts with their positions/jabatan
        $accounts = [
            // 1. SUPER ADMIN - Kepala Sekolah
            [
                'name' => 'Kepala Sekolah',
                'email' => 'kepala@sekolah.id',
                'username' => 'kepala',
                'password' => 'Admin12345!',
                'role' => 'admin',
                'profession' => 'administrator_sistem',
                'is_super' => 1,
            ],
            // 2. ADMIN UTAMA - Wakil Kepala
            [
                'name' => 'Wakil Kepala',
                'email' => 'wakil@sekolah.id',
                'username' => 'wakil',
                'password' => 'Admin12345!',
                'role' => 'admin',
                'profession' => 'administrator_sistem',
                'is_super' => 0,
            ],
            // 3. GURU - Guru Mapel IPA
            [
                'name' => 'Guru IPA',
                'email' => 'ipaguru@sekolah.id',
                'username' => 'ipaguru',
                'password' => 'Guru12345!',
                'role' => 'teacher',
                'profession' => 'guru',
            ],
            // 4. GURU - Guru Mapel IPS
            [
                'name' => 'Guru IPS',
                'email' => 'ipsguru@sekolah.id',
                'username' => 'ipsguru',
                'password' => 'Guru12345!',
                'role' => 'teacher',
                'profession' => 'guru',
            ],
            // 5. GURU - Guru BK
            [
                'name' => 'Guru BK',
                'email' => 'bkguru@sekolah.id',
                'username' => 'bkguru',
                'password' => 'Guru12345!',
                'role' => 'teacher',
                'profession' => 'guru',
            ],
            // 6. LABORAN - Kepala Perpustakaan
            [
                'name' => 'Kepala Perpustakaan',
                'email' => 'perpustakian@sekolah.id',
                'username' => 'perpustakian',
                'password' => 'Laboran12345!',
                'role' => 'laboran',
                'profession' => 'laboran',
            ],
            // 7. LABORAN - Staf Admin
            [
                'name' => 'Staf Admin',
                'email' => 'staf@sekolah.id',
                'username' => 'staf',
                'password' => 'Laboran12345!',
                'role' => 'pegawai',
                'profession' => 'administrator_sistem',
            ],
            // 8. LABORAN - Satpam
            [
                'name' => 'Satpam',
                'email' => 'satpam@sekolah.id',
                'username' => 'satpam',
                'password' => 'Laboran12345!',
                'role' => 'laboran',
                'profession' => 'laboran',
            ],
            // 9. SISWA - Akun siswa (bisa login ke area siswa)
            [
                'name' => 'Siswa Biasa',
                'email' => 'siswa@sekolah.id',
                'username' => 'siswa',
                'password' => 'Siswa12345!',
                'role' => 'student',
                'profession' => 'siswa',
            ],
            // 10. ORANG TUA - Akun orang tua
            [
                'name' => 'Orang Tua Wali',
                'email' => 'ortu@sekolah.id',
                'username' => 'ortu',
                'password' => 'Orang12345!',
                'role' => 'parent',
                'profession' => 'orang_tua',
            ],
        ];

        foreach ($accounts as $acct) {
            // Hapus user lama jika ada
            User::where('email', $acct['email'])->delete();

            // Buat user baru
            $user = User::create([
                'name' => $acct['name'],
                'email' => $acct['email'],
                'username' => $acct['username'],
                'role' => $acct['role'],
                'profession' => $acct['profession'],
                'password' => Hash::make($acct['password']),
                'is_active' => 1,
                'identifier' => $acct['username'],
            ]);

            // Tambah role ke tabel user_roles (jika ada relasi)
            DB::table('roles')->where('code', $acct['role'])->first();

            // Log/create relation user-role
            DB::table('user_roles')->insert([
                'user_id' => $user->id,
                'role_id' => DB::table('roles')->where('code', $acct['role'])->value('id'),
            ]);
        }

        // Also ensure we have the needed roles in the database
        $neededRoles = ['admin', 'teacher', 'student', 'parent', 'pegawai', 'laboran'];
        foreach ($neededRoles as $roleCode) {
            DB::table('roles')->insertOrIgnore([
                'code' => $roleCode,
                'name' => ucfirst($roleCode),
                'is_active' => 1,
            ]);
        }

        // Also ensure professions exist
        $neededProfessions = ['administrator_sistem', 'guru', 'laboran', 'siswa', 'orang_tua'];
        foreach ($neededProfessions as $profCode) {
            DB::table('professions')->insertOrIgnore([
                'code' => $profCode,
                'name' => ucfirst($profCode),
                'is_active' => 1,
            ]);
        }

        // Output summary
        $total = count($accounts);
        echo "Berhasil membuat $total akun dengan jabatan/fungsi berbeda.\n";
        echo "Setiap akun memiliki password yang sama untuk kemudahan testing: '".end($accounts)['password']."'\n";
    }
}
