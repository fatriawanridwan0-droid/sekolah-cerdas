<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class LibraryPermissionSeeder extends Seeder
{
    /**
     * Seeder idempoten untuk permission, pemetaan role, dan pengaturan default
     * modul Perpustakaan. Menggunakan RBAC internal aplikasi (tabel roles,
     * permissions, role_permissions) — bukan tabel Spatie.
     */
    public function run(): void
    {
        $now = now();

        // 1. Pastikan role Kepala Perpustakaan tersedia (role lain sudah ada).
        if (! DB::table('roles')->where('code', 'kepala_perpustakaan')->exists()) {
            DB::table('roles')->insert([
                'code' => 'kepala_perpustakaan',
                'name' => 'Kepala Perpustakaan',
                'description' => 'Penanggung jawab modul perpustakaan sekolah',
                'level' => 48,
                'data_scope' => 'school',
                'is_system' => false,
                'is_active' => true,
                'is_super' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // 2. Registri permission modul perpustakaan.
        //    Format: [code, name, is_super_only]
        $permissions = [
            ['library.dashboard.view', 'Lihat dashboard perpustakaan', false],
            ['library.settings.view', 'Lihat pengaturan perpustakaan', true],
            ['library.settings.edit', 'Ubah pengaturan perpustakaan', true],
            ['library.books.view', 'Lihat katalog buku', false],
            ['library.books.create', 'Tambah buku', false],
            ['library.books.edit', 'Ubah buku', false],
            ['library.books.delete', 'Nonaktifkan buku (retired)', false],
            ['library.copies.view', 'Lihat salinan buku', false],
            ['library.copies.manage', 'Kelola salinan buku', false],
            ['library.loans.view', 'Lihat peminjaman', false],
            ['library.loans.create', 'Buat peminjaman', false],
            ['library.loans.return', 'Proses pengembalian', false],
            ['library.loans.manage', 'Kelola semua peminjaman', false],
            ['library.fines.view', 'Lihat denda', false],
            ['library.fines.pay', 'Bayar / tandai denda lunas', false],
            ['library.budget.view', 'Lihat anggaran perpustakaan', false],
            ['library.budget.create', 'Ajukan usulan anggaran', false],
            ['library.budget.verify', 'Verifikasi usulan anggaran', false],
            ['library.budget.approve', 'Setujui usulan anggaran', false],
            ['library.budget.reject', 'Tolak usulan anggaran', false],
            ['library.budget.realize', 'Realisasi transaksi anggaran', false],
            ['library.budget.export', 'Ekspor data anggaran', false],
            ['library.report.view', 'Lihat laporan perpustakaan', false],
            ['library.report.export', 'Ekspor laporan perpustakaan', false],
            ['library.access.view', 'Lihat akses anggota perpustakaan', false],
            ['library.access.manage', 'Kelola akses anggota perpustakaan', false],
        ];

        foreach ($permissions as [$code, $name, $superOnly]) {
            DB::table('permissions')->updateOrInsert(
                ['code' => $code],
                [
                    'name' => $name,
                    'module' => 'library',
                    'is_super_only' => $superOnly,
                    'updated_at' => $now,
                ]
            );
        }

        $permissionIds = DB::table('permissions')->where('module', 'library')->pluck('id', 'code');
        $roleIds = DB::table('roles')->pluck('id', 'code');
        $allLibrary = $permissionIds->keys()->all();

        $grant = function (string $roleCode, array $codes) use ($roleIds, $permissionIds, $now): void {
            if (! isset($roleIds[$roleCode])) {
                return;
            }
            foreach ($codes as $code) {
                if (! isset($permissionIds[$code])) {
                    continue;
                }
                DB::table('role_permissions')->updateOrInsert(
                    ['role_id' => $roleIds[$roleCode], 'permission_id' => $permissionIds[$code]],
                    ['updated_at' => $now]
                );
            }
        };

        // 3. Pemetaan role -> permission.
        $grant('super_admin', $allLibrary);

        $kepalaPerpus = [
            'library.dashboard.view', 'library.settings.view', 'library.settings.edit',
            'library.books.view', 'library.books.create', 'library.books.edit', 'library.books.delete',
            'library.copies.view', 'library.copies.manage',
            'library.loans.view', 'library.loans.create', 'library.loans.return', 'library.loans.manage',
            'library.fines.view', 'library.fines.pay',
            'library.budget.view', 'library.budget.create', 'library.budget.reject', 'library.budget.export',
            'library.report.view', 'library.report.export',
            'library.access.view', 'library.access.manage',
        ];
        $grant('kepala_perpustakaan', $kepalaPerpus);

        $pustakawan = [
            'library.dashboard.view',
            'library.books.view', 'library.books.create', 'library.books.edit',
            'library.copies.view', 'library.copies.manage',
            'library.loans.view', 'library.loans.create', 'library.loans.return', 'library.loans.manage',
            'library.fines.view', 'library.fines.pay',
            'library.report.view', 'library.access.view',
        ];
        $grant('pustakawan', $pustakawan);

        $grant('guru', ['library.dashboard.view', 'library.books.view']);
        $grant('siswa', ['library.dashboard.view', 'library.books.view', 'library.loans.create', 'library.loans.view']);

        // Semua role aktif selain orang tua/wali boleh menjadi anggota peminjam:
        // dapat melihat dashboard & katalog, serta membuat/melihat peminjaman sendiri.
        $borrowerPermissions = [
            'library.dashboard.view',
            'library.books.view',
            'library.loans.view',
            'library.loans.create',
            // Halaman denda dibatasi ke denda milik sendiri untuk non-petugas.
            'library.fines.view',
        ];
        foreach ($roleIds as $code => $roleId) {
            if (in_array($code, ['orang_tua', 'parent'], true)) {
                continue;
            }
            $grant($code, $borrowerPermissions);
        }
        $grant('tenaga_kependidikan', ['library.dashboard.view', 'library.budget.view', 'library.budget.verify']);
        $grant('kepala_sekolah', [
            'library.dashboard.view', 'library.books.view',
            'library.budget.view', 'library.budget.approve', 'library.budget.reject',
            'library.report.view', 'library.report.export',
        ]);
        $grant('bendahara', [
            'library.dashboard.view',
            'library.budget.view', 'library.budget.export', 'library.budget.realize',
            'library.report.view', 'library.report.export',
            'library.fines.view',
        ]);
        // admin_sekolah mendapat semua permission non-super-only secara dinamis (aturan PermissionService).

        // 4. Pengaturan default (hanya ditambahkan bila belum ada; nilai yang sudah diubah tidak ditimpa).
        $defaults = [
            ['physical_loan_duration_days', '7', 'Durasi peminjaman buku fisik (hari)'],
            ['physical_fine_per_day', '1000', 'Denda keterlambatan buku fisik per hari (Rp)'],
            ['physical_fine_max', '50000', 'Batas maksimum denda per peminjaman (Rp)'],
            ['physical_fine_enabled', '1', 'Aktifkan denda keterlambatan buku fisik'],
            ['physical_allow_indefinite_loan', '1', 'Izinkan peminjaman tanpa jatuh tempo'],
            ['physical_indefinite_requires_approval', '1', 'Peminjaman tanpa jatuh tempo butuh persetujuan'],
            ['physical_late_status_enabled', '1', 'Tandai peminjaman terlambat otomatis'],
            ['digital_access_duration_days', '7', 'Durasi akses buku digital (hari)'],
            ['digital_allow_download', '1', 'Izinkan unduh buku digital (global)'],
            ['digital_auto_approve', '1', 'Setujui otomatis peminjaman digital'],
            ['library_access_expire_months', '6', 'Masa tunggu pencabutan akses setelah lulus/keluar (bulan)'],
        ];

        foreach ($defaults as [$key, $value, $description]) {
            if (! DB::table('library_settings')->where('key', $key)->exists()) {
                DB::table('library_settings')->insert([
                    'module' => 'library',
                    'key' => $key,
                    'value' => $value,
                    'description' => $description,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        if ($this->command) {
            $this->command->info('Library permissions, role mapping, and default settings seeded.');
        }
    }
}
