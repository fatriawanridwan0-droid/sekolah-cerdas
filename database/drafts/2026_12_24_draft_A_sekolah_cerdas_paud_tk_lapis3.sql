-- DRAFT KHUSUS DB A: sekolah_cerdas (DB yang dipakai user)
-- Tanggal: 2026-12-24
-- Tujuan: Sesuaikan penambahan PAUD/TK/SMK + Lapis 3 ke struktur A (sekolah_cerdas)
-- PENTING:
--   - DDL MySQL (ALTER TABLE / CREATE TABLE) menyebabkan implicit COMMIT (tidak bisa rollback).
--   - JANGAN jalankan tanpa backup DB sekolah_cerdas.
--   - Jalankan manual setelah review. Saya TIDAK mengeksekusi otomatis.

-- =========================================================
-- A1. Perluas levels untuk PAUD/TK/SMK (struktur A saat ini: ENUM SD/SMP/SMA)
-- =========================================================
ALTER TABLE levels
  MODIFY COLUMN code ENUM('PAUD','TK','SD','SMP','SMA','SMK') NOT NULL;

INSERT INTO levels (code, name) VALUES
  ('PAUD', 'Pendidikan Anak Usia Dini'),
  ('TK',   'Taman Kanak-Kanak'),
  ('SMK',  'Sekolah Menengah Kejuruan')
ON DUPLICATE KEY UPDATE name = VALUES(name);

-- =========================================================
-- A2. Lapis 3 (Group Menu) - gaya A (BIGINT UNSIGNED, konsisten dengan schema A)
-- =========================================================
CREATE TABLE IF NOT EXISTS `groups` (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(50) NOT NULL UNIQUE,
  name VARCHAR(100) NOT NULL,
  group_level ENUM('admin','user_biasa') NOT NULL DEFAULT 'user_biasa',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  description TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `group_user` (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  group_id BIGINT UNSIGNED NOT NULL,
  user_id BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_group_user (group_id, user_id),
  INDEX idx_group_user_user (user_id),
  CONSTRAINT fk_group_user_group FOREIGN KEY (group_id) REFERENCES `groups`(id) ON DELETE CASCADE,
  CONSTRAINT fk_group_user_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `menus` (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  key_code VARCHAR(100) NOT NULL UNIQUE,
  label VARCHAR(150) NOT NULL,
  route_path VARCHAR(255) NULL,
  parent_id BIGINT UNSIGNED NULL,
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_menus_parent FOREIGN KEY (parent_id) REFERENCES menus(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `group_menu` (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  group_id BIGINT UNSIGNED NOT NULL,
  menu_id BIGINT UNSIGNED NOT NULL,
  can_view TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_group_menu (group_id, menu_id),
  INDEX idx_group_menu_menu (menu_id),
  CONSTRAINT fk_group_menu_group FOREIGN KEY (group_id) REFERENCES `groups`(id) ON DELETE CASCADE,
  CONSTRAINT fk_group_menu_menu FOREIGN KEY (menu_id) REFERENCES menus(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Contoh seed grup (opsional)
INSERT INTO `groups` (code, name, group_level, description) VALUES
  ('super_admin', 'Super Admin', 'admin', 'Akses penuh sistem'),
  ('admin',       'Admin',       'admin', 'Admin operasional sekolah'),
  ('staf',        'Staf/Guru',   'user_biasa', 'Staf/guru sekolah'),
  ('siswa',       'Siswa',       'user_biasa', 'Siswa'),
  ('ortu',        'Orang Tua',   'user_biasa', 'Orang tua/wali')
ON DUPLICATE KEY UPDATE name = VALUES(name), group_level = VALUES(group_level), description = VALUES(description);

-- SELESAI DRAFT. Review dulu sebelum jalankan.