<?php
$pdo = new PDO("mysql:host=127.0.0.1;dbname=sekolah_cerdas","root","Ari1Mayang1#sari");
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Cek semua tables
$stmt = $pdo->query("SHOW TABLES");
echo "Tables in database:\n";
while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "  - " . reset($row) . "\n";
}

// Coba query groups dengan nama yang berbeda
echo "\n--- Coba query groups ---\n";
try {
    $stmt = $pdo->query("SELECT * FROM groups");
    echo "Groups table exists!\n";
    while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo "  id: " . $row['id'] . ", code: " . $row['code'] . "\n";
    }
} catch (Exception $e) {
    echo "Groups query error: " . $e->getMessage() . "\n";
}