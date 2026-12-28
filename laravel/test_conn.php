<?php
$pdo = new PDO("mysql:host=127.0.0.1;dbname=sekolah_cerdas","root","Ari1Mayang1#sari");
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
echo "Connection OK\n";

// Simple query
$stmt = $pdo->query("SELECT 1");
echo "Query OK: " . $stmt->fetchColumn() . "\n";