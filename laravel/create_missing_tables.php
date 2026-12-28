<?php
/*
 * Script untuk membuat tabel-tabel yang masih hilang di database sekolah_cerdas
 * Termasuk: class_teacher_access untuk fitur jadwal tugas guru
 */
$pdo = new PDO("mysql:host=127.0.0.1;dbname=sekolah_cerdas", "root", "Ari1Mayang1#sari");
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

echo "=== Membuat tabel class_teacher_access ===\n\n";

// Create class_teacher_access table
// Query dari error: select class_id from class_teacher_access where teacher_id = 1044 and status = accepted
$pdo->exec("CREATE TABLE IF NOT EXISTS `class_teacher_access` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `teacher_id` bigint unsigned NOT NULL,
  `class_id` bigint unsigned NOT NULL,
  `status` enum('pending','accepted','rejected') DEFAULT 'pending',
  `assigned_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_teacher_class` (`teacher_id`,`class_id`),
  KEY `class_id` (`class_id`),
  CONSTRAINT `class_teacher_access_ibfk_1` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `class_teacher_access_ibfk_2` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

");
echo "✓ class_teacher_access dibuat\n";

echo "\n=== Selesai ===\n";