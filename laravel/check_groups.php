<?php
$pdo = new PDO("mysql:host=127.0.0.1;dbname=sekolah_cerdas","root","Ari1Mayang1#sari");
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Deskripsi tabel groups
echo "=== Deskripsi tabel groups ===\n";
$stmt = $pdo->query("DESCRIBE groups");
while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "  Field: " . $row['Field'] . " | Type: " . $row['Type'] . " | Null: " . $row['Null'] . " | Key: " . $row['Key'] . " | Default: " . ($row['Default'] ?? 'NULL') . "\n";
}

// Coba query dengan tanda kutip ganda
echo "\n--- Coba query dengan escape ---\n";
try {
    $stmt = $pdo->query("SELECT id, code FROM \"groups\"");
    echo "Query with double quotes succeeded!\n";
    while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo "  id: " . $row['id'] . ", code: " . $row['code'] . "\n";
    }
} catch (Exception $e) {
    echo "Double quotes failed: " . $e->getMessage() . "\n";
}

// Coba query tanpa tanda kutip tapi pakai backtick
echo "\n--- Coba query dengan backtick ---\n";
try {
    $stmt = $pdo->query("SELECT id, code FROM groups");
    echo "Query with backtick succeeded!\n";
    while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo "  id: " . $row['id'] . ", code: " . $row['code'] . "\n";
    }
} catch (Exception $e) {
    echo "Backtick failed: " . $e->getMessage() . "\n";
}