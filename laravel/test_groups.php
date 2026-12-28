<?php
$pdo = new PDO("mysql:host=127.0.0.1;dbname=sekolah_cerdas","root","Ari1Mayang1#sari");
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// List all tables
$stmt = $pdo->query("SHOW TABLES");
echo "Tables: ";
while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo $row[0] . " ";
}
echo "\n";

// Try to get groups
$stmt = $pdo->query("SELECT * FROM groups");
echo "Groups: ";
if ($stmt->rowCount() > 0) {
    while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo $row["id"] . "(" . $row["code"] . ") ";
    }
} else {
    echo "No groups found";
}
echo "\n";