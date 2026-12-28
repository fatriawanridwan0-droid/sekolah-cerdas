<?php
/*
 * Script untuk membuat tabel class_duty_schedules yang hilang
 * Error: select * from class_duty_schedules where class_id = 1 and status = published order by id desc limit 1
 */
$pdo = new PDO("mysql:host=127.0.0.1;dbname=sekolah_cerdas", "root", "Ari1Mayang1#sari");
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

echo "=== Membuat tabel class_duty_schedules ===\n\n";

// Create class_duty_schedules table
$sql = "CREATE TABLE IF NOT EXISTS `class_duty_schedules` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `class_id` bigint unsigned NOT NULL,
  `teacher_id` bigint unsigned DEFAULT NULL,
  `subject` varchar(200) DEFAULT NULL,
  `day` varchar(50) DEFAULT NULL,
  `period` varchar(20) DEFAULT NULL,
  `status` enum('draft','published','archived') DEFAULT 'draft',
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `class_id` (`class_id`),
  KEY `teacher_id` (`teacher_id`),
  KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

";
$pdo->exec($sql);
echo "library_duty_schedules dibuat\n";

echo "\n=== Selesai ===\n";