-- Jalankan setelah database sekolah_cerdas berhasil dibuat melalui akun administrator MySQL.
-- Ganti password dan host sesuai lingkungan server.
CREATE USER IF NOT EXISTS 'sekolah_app'@'localhost' IDENTIFIED BY 'GANTI_PASSWORD_ACAK_YANG_PANJANG';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE ON sekolah_cerdas.* TO 'sekolah_app'@'localhost';
FLUSH PRIVILEGES;

-- Catatan:
-- 1) Gunakan akun administrator DB hanya untuk membuat database/schema dan akun aplikasi.
-- 2) Akun aplikasi dibatasi pada database sekolah_cerdas, tidak boleh mengakses database lain.
-- 3) Jika aplikasi diakses dari host lain, ganti 'localhost' dengan alamat host aplikasi yang spesifik.
-- 4) Jangan gunakan '%' jika tidak diperlukan.
