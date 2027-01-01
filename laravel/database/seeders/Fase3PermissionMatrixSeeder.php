<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class Fase3PermissionMatrixSeeder extends Seeder
{
    // Matriks permission resmi. Modul baru cukup menambah baris di sini.
    public function run(): void
    {
        $now = now();
        $permissions = [
            ['admin.access', 'Akses modul admin', 'admin', false],
            ['teacher.access', 'Akses modul guru', 'teacher', false],
            ['student.access', 'Akses modul siswa', 'student', false],
            ['users.view', 'Lihat pengguna', 'users', false],
            ['users.create', 'Tambah pengguna', 'users', false],
            ['users.update', 'Ubah pengguna', 'users', false],
            ['users.delete', 'Hapus pengguna', 'users', false],
            ['users.reset_password', 'Reset password pengguna', 'users', false],
            ['users.impersonate', 'Masuk sebagai pengguna', 'users', true],
            ['roster.view', 'Lihat daftar induk', 'roster', false],
            ['roster.create', 'Tambah daftar induk', 'roster', false],
            ['roster.export', 'Ekspor daftar induk', 'roster', false],
            ['students.view', 'Lihat data siswa', 'students', false],
            ['classes.view', 'Lihat kelas', 'classes', false],
            ['classes.create', 'Tambah kelas', 'classes', false],
            ['classes.update', 'Ubah kelas', 'classes', false],
            ['classes.delete', 'Hapus kelas', 'classes', false],
            ['subjects.view', 'Lihat mata pelajaran', 'subjects', false],
            ['subjects.create', 'Tambah mata pelajaran', 'subjects', false],
            ['subjects.update', 'Ubah mata pelajaran', 'subjects', false],
            ['subjects.delete', 'Hapus mata pelajaran', 'subjects', false],
            ['teaching_assignments.view', 'Lihat penugasan guru', 'teaching_assignments', false],
            ['teaching_assignments.create', 'Tambah penugasan guru', 'teaching_assignments', false],
            ['academic_years.view', 'Lihat tahun ajaran', 'academic_years', false],
            ['academic_years.create', 'Tambah tahun ajaran', 'academic_years', false],
            ['academic_years.activate', 'Aktifkan tahun ajaran', 'academic_years', false],
            ['timetable.view', 'Lihat jadwal', 'timetable', false],
            ['timetable.create', 'Tambah jadwal', 'timetable', false],
            ['promotion.view', 'Lihat kenaikan kelas', 'promotion', false],
            ['promotion.manage', 'Jalankan kenaikan kelas', 'promotion', false],
            ['announcements.view', 'Lihat pengumuman', 'announcements', false],
            ['announcements.create', 'Buat pengumuman', 'announcements', false],
            ['announcements.update', 'Ubah pengumuman', 'announcements', false],
            ['announcements.delete', 'Hapus pengumuman', 'announcements', false],
            ['reports.view', 'Lihat laporan', 'reports', false],
            ['reports.export', 'Ekspor laporan', 'reports', false],
            ['attendance.view', 'Lihat absensi', 'attendance', false],
            ['attendance.create', 'Isi absensi', 'attendance', false],
            ['attendance.update', 'Ubah absensi', 'attendance', false],
            ['attendance.delete', 'Hapus absensi', 'attendance', false],
            ['assignments.view', 'Lihat tugas', 'assignments', false],
            ['assignments.create', 'Buat tugas', 'assignments', false],
            ['assignments.update', 'Ubah tugas', 'assignments', false],
            ['assignments.delete', 'Hapus tugas', 'assignments', false],
            ['assignments.submit', 'Kumpulkan tugas', 'assignments', false],
            ['submissions.grade', 'Nilai pengumpulan tugas', 'submissions', false],
            ['grades.view', 'Lihat nilai', 'grades', false],
            ['grades.create', 'Tambah nilai', 'grades', false],
            ['grades.update', 'Ubah nilai', 'grades', false],
            ['grades.delete', 'Hapus nilai', 'grades', false],
            ['report_cards.view', 'Lihat rapor', 'report_cards', false],
            ['report_cards.generate', 'Susun rapor', 'report_cards', false],
            ['report_cards.export_pdf', 'Unduh rapor PDF', 'report_cards', false],
            ['files.download', 'Unduh file', 'files', false],
            ['files.upload', 'Unggah file', 'files', false],
            ['guide.view', 'Lihat panduan aplikasi', 'guide', false],
            ['system.roles.manage', 'Kelola role & permission', 'system', true],
            ['system.professions.manage', 'Kelola profesi', 'system', true],
            ['system.account_types.manage', 'Kelola account type', 'system', true],
            ['system.settings.manage', 'Kelola konfigurasi inti', 'system', true],
            ['system.schools.manage', 'Kelola sekolah', 'system', true],
            ['system.audit.view', 'Lihat audit sistem', 'system', true],
            // Group Access (Lapis 2) - pembagian akses berdasarkan grup/divisi
            ['group.view', 'Lihat akses grup', 'group', false],
            ['group.manage', 'Kelola akses grup', 'group', false],
            ['group.members.manage', 'Kelola anggota grup', 'group', false],
            // Menu Visibility (Lapis 2/3) - visibilitas menu
            ['menu.view', 'Lihat master menu', 'menu', false],
            ['menu.manage', 'Kelola master menu', 'menu', false],
            // Pengaturan Sekolah - hanya Super Admin
            ['sekolah.view', 'Lihat pengaturan sekolah', 'sekolah', false],
            ['sekolah.manage', 'Kelola pengaturan sekolah', 'sekolah', true],
            ['alp.registration.siswa.approve', 'Terima pendaftaran ALP siswa', 'alp_registration', false],
            ['alp.registration.staff_guru.approve', 'Terima pendaftaran ALP staff/guru', 'alp_registration', false],
            ['alp.registration.admin.approve', 'Terima pendaftaran ALP admin', 'alp_registration', false],
            ['alp.registration.orang_tua.approve', 'Terima pendaftaran ALP orang tua', 'alp_registration', false],
        ];
        foreach ($permissions as [$code, $name, $module, $superOnly]) {
            DB::table('permissions')->updateOrInsert(['code' => $code], [
                'name' => $name, 'module' => $module, 'is_super_only' => $superOnly, 'updated_at' => $now,
            ]);
        }

        $permissionIds = DB::table('permissions')->pluck('id', 'code');
        $roleIds = DB::table('roles')->pluck('id', 'code');
        $grant = function (string $role, array $codes) use ($roleIds, $permissionIds, $now) {
            if (! isset($roleIds[$role])) {
                return;
            }
            foreach ($codes as $code) {
                if (! isset($permissionIds[$code])) {
                    continue;
                }
                DB::table('role_permissions')->updateOrInsert(
                    ['role_id' => $roleIds[$role], 'permission_id' => $permissionIds[$code]],
                    ['updated_at' => $now]
                );
            }
        };

        $guru = ['teacher.access', 'attendance.view', 'attendance.create', 'attendance.update', 'attendance.delete',
            'assignments.view', 'assignments.create', 'assignments.update', 'assignments.delete', 'submissions.grade',
            'grades.view', 'grades.create', 'grades.update', 'files.download', 'files.upload', 'announcements.view',
            'report_cards.view', 'guide.view'];
        $grant('guru', $guru);
        $grant('wali_kelas', array_merge($guru, ['students.view', 'report_cards.generate']));
        $grant('guru_bk', array_merge($guru, ['students.view']));
        $grant('siswa', ['student.access', 'assignments.view', 'assignments.submit', 'grades.view', 'report_cards.view',
            'report_cards.export_pdf', 'files.download', 'files.upload', 'announcements.view', 'guide.view']);
        $grant('kepala_sekolah', ['reports.view', 'classes.view', 'subjects.view', 'academic_years.view', 'timetable.view',
            'announcements.view', 'students.view', 'guide.view']);
        $grant('operator', ['admin.access', 'users.view', 'roster.view', 'roster.create', 'classes.view', 'subjects.view',
            'teaching_assignments.view', 'academic_years.view', 'timetable.view', 'announcements.view', 'guide.view']);
        $grant('bendahara', ['admin.access', 'reports.view', 'guide.view']);
        $grant('pustakawan', ['admin.access', 'guide.view']);
        $grant('laboran', ['admin.access', 'guide.view']);
        $grant('tenaga_kependidikan', ['admin.access', 'guide.view']);

        // admin_sekolah tidak di-assign manual: aturan dinamis memberi semua permission non-super-only.
        $adminSekolahCodes = [
            'group.view', 'group.manage', 'group.members.manage',
            'menu.view', 'menu.manage',
            'sekolah.view',
        ];
        foreach ($adminSekolahCodes as $code) {
            if (isset($permissionIds[$code])) {
                DB::table('role_permissions')->updateOrInsert(
                    ['role_id' => $roleIds['admin_sekolah'], 'permission_id' => $permissionIds[$code]],
                    ['updated_at' => $now]
                );
            }
        }
    }
}
