<?php
/*
 * Script untuk membuat tabel-tabel perpustakah yang hilang
 * berdasarkan migration 2026_12_27_213000_create_library_settings_and_books_tables.php
 */
$pdo = new PDO("mysql:host=127.0.0.1;dbname=sekolah_cerdas", "root", "Ari1Mayang1#sari");
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

echo "=== Membuat tabel perpustakah yang hilang ===\n\n";

// 1. library_settings
$pdo->exec("CREATE TABLE IF NOT EXISTS `library_settings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `module` varchar(50) DEFAULT 'library',
  `key` varchar(100) UNIQUE,
  `value` text,
  `description` text,
  `created_by` bigint unsigned DEFAULT NULL,
  `updated_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `library_settings_module_key_unique` (`module`,`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");
echo "✓ library_settings dibuat\n";

// 2. library_books
$pdo->exec("CREATE TABLE IF NOT EXISTS `library_books` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(200) NOT NULL,
  `author` varchar(200) DEFAULT NULL,
  `publisher` varchar(200) DEFAULT NULL,
  `isbn` varchar(30) DEFAULT NULL,
  `category` varchar(100) DEFAULT NULL,
  `description` text,
  `book_type` enum('fisik','digital') DEFAULT 'fisik',
  `status` enum('active','retired','lost','damaged') DEFAULT 'active',
  `loan_policy` enum('returnable','on_site_only','indefinite') DEFAULT 'returnable',
  `physical_copy_count` int DEFAULT 0,
  `digital_license_count` int DEFAULT 0,
  `fine_per_day` decimal(12,2) DEFAULT 0,
  `fine_enabled` tinyint(1) DEFAULT 1,
  `cover_path` varchar(255) DEFAULT NULL,
  `digital_file_path` varchar(255) DEFAULT NULL,
  `digital_file_name` varchar(255) DEFAULT NULL,
  `digital_file_size` bigint unsigned DEFAULT NULL,
  `download_policy` enum('allow','deny','approval') DEFAULT 'allow',
  `created_by` bigint unsigned DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `book_type` (`book_type`),
  KEY `status` (`status`),
  KEY `isbn` (`isbn`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");
echo "✓ library_books dibuat\n";

// 3. library_copies
$pdo->exec("CREATE TABLE IF NOT EXISTS `library_copies` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `book_id` bigint unsigned NOT NULL,
  `copy_number` varchar(60) UNIQUE,
  `condition` enum('new','good','fair','poor','retired') DEFAULT 'good',
  `status` enum('available','loaned','maintenance','lost','damaged') DEFAULT 'available',
  `notes` text,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `book_id` (`book_id`),
  CONSTRAINT `library_copies_ibfk_1` FOREIGN KEY (`book_id`) REFERENCES `library_books` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");
echo "✓ library_copies dibuat\n";

// 4. library_loans
$pdo->exec("CREATE TABLE IF NOT EXISTS `library_loans` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `book_id` bigint unsigned DEFAULT NULL,
  `copy_id` bigint unsigned DEFAULT NULL,
  `student_user_id` bigint unsigned NOT NULL,
  `loan_type` enum('fisik','digital') DEFAULT 'fisik',
  `loan_date` date NOT NULL,
  `due_date` date DEFAULT NULL,
  `started_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `return_date` date DEFAULT NULL,
  `status` enum('active','returned','overdue','lost','waived') DEFAULT 'active',
  `notes` text,
  `created_by` bigint unsigned DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `student_user_id` (`student_user_id`),
  KEY `due_date` (`due_date`),
  KEY `book_id` (`book_id`),
  CONSTRAINT `library_loans_ibfk_1` FOREIGN KEY (`book_id`) REFERENCES `library_books` (`id`) ON DELETE CASCADE,
  CONSTRAINT `library_loans_ibfk_2` FOREIGN KEY (`copy_id`) REFERENCES `library_copies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `library_loans_ibfk_3` FOREIGN KEY (`student_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");
echo "✓ library_loans dibuat\n";

// 5. library_fines
$pdo->exec("CREATE TABLE IF NOT EXISTS `library_fines` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `loan_id` bigint unsigned NOT NULL,
  `amount` decimal(12,2) DEFAULT 0,
  `due_date` date DEFAULT NULL,
  `calculated_at` date DEFAULT NULL,
  `status` enum('unpaid','paid','waived') DEFAULT 'unpaid',
  `paid_by` bigint unsigned DEFAULT NULL,
  `paid_at` date DEFAULT NULL,
  `payment_method` varchar(50) DEFAULT NULL,
  `transaction_id` varchar(100) DEFAULT NULL,
  `payment_note` text,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `loan_id` (`loan_id`),
  KEY `loan_id_status` (`loan_id`,`status`),
  CONSTRAINT `library_fines_ibfk_1` FOREIGN KEY (`loan_id`) REFERENCES `library_loans` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");
echo "✓ library_fines dibuat\n";

// 6. library_access_history
$pdo->exec("CREATE TABLE IF NOT EXISTS `library_access_history` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `action` enum('activate','deactivate','graduate','withdraw','re_enroll','transfer') NOT NULL,
  `action_date` date NOT NULL,
  `reason` text,
  `admin_notes` text,
  `created_by` bigint unsigned DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `user_id_action_date` (`user_id`,`action_date`),
  CONSTRAINT `library_access_history_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");
echo "✓ library_access_history dibuat\n";

// 7. library_budget_proposals
$pdo->exec("CREATE TABLE IF NOT EXISTS `library_budget_proposals` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(200) NOT NULL,
  `description` text,
  `amount` decimal(15,2) DEFAULT 0,
  `proposal_type` enum('buku_baru','penggantian','nonaktifan','sarana'),
  `status` enum('pending','verified','approved','rejected') DEFAULT 'pending',
  `proposed_by` bigint unsigned,
  `verified_by` bigint unsigned DEFAULT NULL,
  `verified_at` timestamp NULL DEFAULT NULL,
  `approved_by` bigint unsigned DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `approval_note` text,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `status` (`status`),
  KEY `proposed_by` (`proposed_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");
echo "✓ library_budget_proposals dibuat\n";

// 8. library_budget_transactions
$pdo->exec("CREATE TABLE IF NOT EXISTS `library_budget_transactions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `proposal_id` bigint unsigned DEFAULT NULL,
  `transaction_type` varchar(50),
  `amount` decimal(15,2) DEFAULT 0,
  `description` text,
  `status` enum('draft','verified','approved','rejected','completed') DEFAULT 'draft',
  `verified_by` bigint unsigned DEFAULT NULL,
  `approved_by` bigint unsigned DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `proposal_id` (`proposal_id`),
  KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");
echo "✓ library_budget_transactions dibuat\n";

// 9. library_upload_jobs - untuk mengupload berkas ke storage
$pdo->exec("CREATE TABLE IF NOT EXISTS `library_upload_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `original_name` varchar(255) NOT NULL,
  `file_size` bigint unsigned DEFAULT NULL,
  `mime_type` varchar(100) DEFAULT NULL,
  `status` enum('pending','processing','completed','failed') DEFAULT 'pending',
  `library_book_id` bigint unsigned DEFAULT NULL,
  `error_message` text,
  `completed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `library_book_id` (`library_book_id`),
  CONSTRAINT `library_upload_jobs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `library_upload_jobs_ibfk_2` FOREIGN KEY (`library_book_id`) REFERENCES `library_books` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");
echo "✓ library_upload_jobs dibuat\n";

echo "\n=== Semua tabel perpustakah berhasil dibuat ===\n";