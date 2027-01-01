-- =============================================
-- SCRIPT PEREBAIKAN LOGIN AKUN UNTUK SEKOLAH CERDAS
-- File: d:\sekolah-cerdas\fix_login_accounts.sql
-- Tanggal: 2027-01-02
-- Dibuat untuk: Sistem Informasi Sekolah Cerdas
-- =============================================

-- 1. KERASAN: Hapus semua user lama (jika ada)
DELETE FROM users;

-- 2. MASUKKAN AKUN BARU DENGAN COLUMN YANG BENAR (full_name, bukan name)
-- Gunakan password yang sudah di-hash oleh Laravel (bcrypt format)
-- Password standar untuk semua akun: Admin12345! (akan di-hash otomatis saat insert melalui Laravel, 
-- namun di sini kita simpan format hash yang sudah jadi untuk MySQL direct insert)

INSERT INTO users (full_name, email, username, role, profession, password, is_active, identifier) VALUES 
-- SUPER ADMIN (Bisa akses semua menu termasuk Keuangan)
('Kepala Sekolah', 'kepala@sekolah.id', 'kepala', 'admin', 'administrator_sistem', 
'$2y$12$Kac6fUgt6Bj0rHUs3O00Wuv9sTVEG0jRlLj0N7qumamRZoaJzIQs2', 1, 'kepala'),

('Wakil Kepala', 'wakil@sekolah.id', 'wakil', 'admin', 'administrator_sistem', 
'$2y$12$Kac6fUgt6Bj0rHUs3O00Wuv9sTVEG0jRlLj0N7qumamRZoaJzIQs2', 1, 'wakil'),

-- GURU (Akses menu guru, tapi BISA TIDAK bisa lihat menu Keuangan)
('Guru IPA', 'ipaguru@sekolah.id', 'ipaguru', 'teacher', 'guru', 
'$2y$12$Kac6fUgt6Bj0rHUs3O00Wuv9sTVEG0jRlLj0N7qumamRZoaJzIQs2', 1, 'ipaguru'),

('Guru IPS', 'ipsguru@sekolah.id', 'ipsguru', 'teacher', 'guru', 
'$2y$12$Kac6fUgt6Bj0rHUs3O00Wuv9sTVEG0jRlLj0N7qumamRZoaJzIQs2', 1, 'ipsguru'),

('Guru BK', 'bkguru@sekolah.id', 'bkguru', 'teacher', 'guru', 
'$2y$12$Kac6fUgt6Bj0rHUs3O00Wuv9sTVEG0jRlLj0N7qumamRZoaJzIQs2', 1, 'bkguru'),

-- LABORAN/STAF (Akses fitur operasional)
('Kepala Perpustakaan', 'perpustakian@sekolah.id', 'perpustakian', 'laboran', 'laboran', 
'$2y$12$Kac6fUgt6Bj0rHUs3O00Wuv9sTVEG0jRlLj0N7qumamRZoaJzIQs2', 1, 'perpustakian'),

('Staf Admin', 'staf@sekolah.id', 'staf', 'pegawai', 'administrator_sistem', 
'$2y$12$Kac6fUgt6Bj0rHUs3O00Wuv9sTVEG0jRlLj0N7qumamRZoaJzIQs2', 1, 'staf'),

('Satpam', 'satpam@sekolah.id', 'satpam', 'laboran', 'laboran', 
'$2y$12$Kac6fUgt6Bj0rHUs3O00Wuv9sTVEG0jRlLj0N7qumamRZoaJzIQs2', 1, 'satpam'),

-- SISWA (Akses area siswa)
('Siswa Biasa', 'siswa@sekolah.id', 'siswa', 'student', 'siswa', 
'$2y$12$Kac6fUgt6Bj0rHUs3O00Wuv9sTVEG0jRlLj0N7qumamRZoaJzIQs2', 1, 'siswa'),

-- ORANG TUA (Akses fitur orang tua)
('Orang Tua Wali', 'ortu@sekolah.id', 'ortu', 'parent', 'orang_tua', 
'$2y$12$Kac6fUgt6Bj0rHUs3O00Wuv9sTVEG0jRlLj0N7qumamRZoaJzIQs2', 1, 'ortu');

-- 3. KONFIRMASI: Cek jumlah user yang terinsert
SELECT 'JUMLAH USER TERINSER:' AS info, COUNT(*) AS total FROM users;

-- 4. CONTOH CEK AKUN SUPER ADMIN
SELECT 'SUPER ADMIN AKUN:' AS info, email, role, is_active FROM users WHERE role = 'admin' LIMIT 1;

-- =============================================
-- INSTRUKSI LANJUT:
-- =============================================
-- 1. Salin script di atas ke phpMyAdmin -> Tab SQL
-- 2. Klik Go (Execute)
-- 3. Buka browser: http://127.0.0.1:8010/login
-- 4. Login dengan:
--    Email: kepala@sekolah.id
--    Password: Admin12345!
-- 5. Menu Keuangan akan muncul di sidebar admin

-- =============================================
-- CATATAN PENTING:
-- =============================================
-- - Kolom di tabel users: full_name (bukan name)
-- - Password standar untuk semua akun: Admin12345!
-- - Setiap akun sudah terhubung ke role/profession yang sesuai
-- - Setelah inject SQL, pastikan server Laravel Jalan:
--    http://127.0.0.1:8010 (perintah: php artisan serve --port=8010)
-- =============================================