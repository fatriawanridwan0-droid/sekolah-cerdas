-- DRAFT ONLY — JANGAN DIJALANKAN KE DB TANPA IZIN EKSPLISIT
-- Tanggal: 2026-12-24
-- Tujuan: Draft penambahan jenjang PAUD/TK (peta B / si_sekolah) + Lapis 3 (group menu)
-- Status: BELUM DIEKSEKUSI. Belum diverifikasi ke DB.
-- Konteks: 1 sekolah, jenjang lengkap Paud-TK-SD-SMP-SMA-SMK (sesuai pendidikan Indonesia)

START TRANSACTION;

-- =========================================================
-- A. DRAFT: Jenjang PAUD + TK (tambahan ke jenjang_pendidikan)
-- =========================================================
-- Catatan: schema B lama punya SD/SMP/SMA/SMK.
-- Urutan usulan: PAUD(0), TK(1), SD(2), SMP(3), SMA(4), SMK(5)
-- Perlu konfirmasi final sebelum eksekusi.

INSERT INTO jenjang_pendidikan
  (nama_jenjang, singkatan, tingkat_mulai, tingkat_akhir, urutan, deskripsi, created_by)
VALUES
  ('Pendidikan Anak Usia Dini', 'PAUD', 0, 0, 0, 'Jenjang paling awal (kelompok/usia dini).', NULL),
  ('Taman Kanak-Kanak',         'TK',   1, 2, 1, 'Jenjang pendidikan setelah PAUD (TK A/TK B).', NULL)
ON DUPLICATE KEY UPDATE
  nama_jenjang = VALUES(nama_jenjang),
  tingkat_mulai = VALUES(tingkat_mulai),
  tingkat_akhir = VALUES(tingkat_akhir),
  urutan = VALUES(urutan),
  deskripsi = VALUES(deskripsi);

-- Contoh tingkatan PAUD/TK (sesuaikan dengan konvensi sekolah)
-- PAUD: 1 kelompok (tingkat 0) ; TK: TK A (1), TK B (2)
-- INSERT INTO tingkatan (jenjang_id, nama_tingkatan, created_by)
-- SELECT id, '0', NULL FROM jenjang_pendidikan WHERE singkatan='PAUD';
-- INSERT INTO tingkatan (jenjang_id, nama_tingkatan, created_by)
-- SELECT id, 'A', NULL FROM jenjang_pendidikan WHERE singkatan='TK';
-- INSERT INTO tingkatan (jenjang_id, nama_tingkatan, created_by)
-- SELECT id, 'B', NULL FROM jenjang_pendidikan WHERE singkatan='TK';

-- =========================================================
-- B. DRAFT: Lapis 3 (Group Menu / Visibilitas Modul)
-- =========================================================
-- Tujuan: user hanya melihat menu relevan.
-- 2 level grup: admin, user_biasa (sesuai keputusan user)
-- Lapis 3 = visibilitas menu. Lapis 2 (role_hak_aksi) = izin aksi.

CREATE TABLE IF NOT EXISTS groups (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code          VARCHAR(50)  NOT NULL COMMENT 'Kode unik grup, mis. super_admin, admin, guru, siswa, ortu',
  name          VARCHAR(100) NOT NULL,
  group_level   ENUM('admin','user_biasa') NOT NULL DEFAULT 'user_biasa' COMMENT '2 level grup: admin / user_biasa',
  is_active     TINYINT(1)   NOT NULL DEFAULT 1,
  description   TEXT NULL,
  created_by    INT UNSIGNED NULL,
  created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_by    INT UNSIGNED NULL,
  updated_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_groups_code (code),
  CONSTRAINT fk_groups_created_by FOREIGN KEY (created_by) REFERENCES users (id) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT fk_groups_updated_by FOREIGN KEY (updated_by) REFERENCES users (id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS group_user (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  group_id    INT UNSIGNED NOT NULL,
  user_id     INT UNSIGNED NOT NULL,
  created_by  INT UNSIGNED NULL,
  created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_by  INT UNSIGNED NULL,
  updated_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_group_user (group_id, user_id),
  KEY idx_group_user_user (user_id),
  CONSTRAINT fk_group_user_group FOREIGN KEY (group_id) REFERENCES groups (id) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_group_user_user FOREIGN KEY (user_id) REFERENCES users (id) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_group_user_created_by FOREIGN KEY (created_by) REFERENCES users (id) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT fk_group_user_updated_by FOREIGN KEY (updated_by) REFERENCES users (id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS menus (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  key_code    VARCHAR(100) NOT NULL COMMENT 'Kode unik menu/modul, mis. admin.users, teacher.attendance',
  label       VARCHAR(150) NOT NULL,
  route_path  VARCHAR(255) NULL,
  parent_id   INT UNSIGNED NULL,
  sort_order  INT NOT NULL DEFAULT 0,
  is_active   TINYINT(1) NOT NULL DEFAULT 1,
  created_by  INT UNSIGNED NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_by  INT UNSIGNED NULL,
  updated_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_menus_key_code (key_code),
  KEY idx_menus_parent (parent_id),
  CONSTRAINT fk_menus_parent FOREIGN KEY (parent_id) REFERENCES menus (id) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT fk_menus_created_by FOREIGN KEY (created_by) REFERENCES users (id) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT fk_menus_updated_by FOREIGN KEY (updated_by) REFERENCES users (id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS group_menu (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  group_id    INT UNSIGNED NOT NULL,
  menu_id     INT UNSIGNED NOT NULL,
  can_view    TINYINT(1) NOT NULL DEFAULT 1,
  created_by  INT UNSIGNED NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_by  INT UNSIGNED NULL,
  updated_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_group_menu (group_id, menu_id),
  KEY idx_group_menu_menu (menu_id),
  CONSTRAINT fk_group_menu_group FOREIGN KEY (group_id) REFERENCES groups (id) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_group_menu_menu FOREIGN KEY (menu_id) REFERENCES menus (id) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_group_menu_created_by FOREIGN KEY (created_by) REFERENCES users (id) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT fk_group_menu_updated_by FOREIGN KEY (updated_by) REFERENCES users (id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Contoh seed grup (DRAFT, sesuaikan ID/strategi)
-- INSERT INTO groups (code,name,group_level,description) VALUES
-- ('super_admin','Super Admin','admin','Akses penuh sistem'),
-- ('admin','Admin','admin','Admin operasional sekolah'),
-- ('staf','Staf/Guru','user_biasa','Staf/guru sekolah'),
-- ('siswa','Siswa','user_biasa','Siswa'),
-- ('ortu','Orang Tua','user_biasa','Orang tua/wali');

ROLLBACK; -- DRAFT: sengaja rollback. Hapus baris ini hanya jika sudah ada izin eksekusi DB.
