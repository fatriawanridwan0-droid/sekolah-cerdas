<?php
$pdo = new PDO("mysql:host=127.0.0.1;dbname=sekolah_cerdas","root","Ari1Mayang1#sari");
$stmt = $pdo->prepare("SELECT id, code FROM groups WHERE code = ?");
$stmt->execute(["teacher"]);
$teacherGroup = $stmt->fetch(PDO::FETCH_ASSOC);
echo "Teacher group: " . $teacherGroup["code"] . " => id: " . $teacherGroup["id"] . "\n";
echo "Group id: " . $teacherGroup["id"] . "\n";