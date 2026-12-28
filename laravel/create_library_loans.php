<?php
require 'vendor/autoload.php';

$pdo = new PDO("mysql:host=127.0.0.1;dbname=sekolah_cerdas", "root", "");
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Create library_loans table
$pdo->exec("CREATE TABLE `library_loans` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci);

echo "library_loans table created successfully\n";

// Also create library_fines table (needed for the fines system)
$pdo->exec("CREATE TABLE `library_fines` (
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

echo "library_fines table created successfully\n";

// Create library_copies table if not exists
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

echo "library_copies table ensured\n";

// Create library_books table if not exists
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

echo "library_books table ensured\n";

echo "\n=== All library tables created/verified ===\n";