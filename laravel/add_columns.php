<?php
require "vendor/autoload.php";
$pdo = new PDO("mysql:host=127.0.0.1;dbname=sekolah_cerdas", "root", "");
$pdo->setAttribute PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION;

// Add username to users (with default empty string to avoid null issues)
echo "Adding username to users...\n";
try {
    $pdo->exec("ALTER TABLE users ADD username VARCHAR(255) UNIQUE DEFAULT ''");
    echo "OK\n";
} catch (Exception $e) {
    echo "GAGAL username: " . $e->getMessage() . "\n";
}

// Add phone to users
echo "Adding phone to users...\n";
try {
    $pdo->exec("ALTER TABLE users ADD phone VARCHAR(50) NULL DEFAULT NULL");
    echo "OK\n";
} catch (Exception $e) {
    echo "GAGAL phone: " . $e->getMessage() . "\n";
}

// Add nis_nisn to student_profiles
echo "Adding nis_nisn to student_profiles...\n";
try {
    $pdo->exec("ALTER TABLE student_profiles ADD nis_nisn VARCHAR(50) UNIQUE DEFAULT NULL");
    echo "OK\n";
} catch (Exception $e) {
    echo "GAGAL nis_nisn: " . $e->getMessage() . "\n";
}

// Add nip to staff_profiles
echo "Adding nip to staff_profiles...\n";
try {
    $pdo->exec("ALTER TABLE staff_profiles ADD nip VARCHAR(50) UNIQUE DEFAULT NULL");
    echo "OK\n";
} catch (Exception $e) {
    echo "GAGAL nip: " . $e->getMessage() . "\n";
}

echo "\nSelesai.\n";