<?php
// Add teacher menu entries to group_menu
$pdo = new PDO("mysql:host=127.0.0.1;dbname=sekolah_cerdas","root","Ari1Mayang1#sari");

// 1. Dapatkan group_id teacher
$stmt = $pdo->prepare("SELECT id FROM groups WHERE code = ?");
$stmt->execute(["teacher"]);
$teacherGroup = $stmt->fetch(PDO::FETCH_ASSOC);
$teacherGroupId = $teacherGroup["id"];
echo "Teacher group id: $teacherGroupId\n";

// 2. Dapatkan semua menu
$stmt = $pdo->query("SELECT id, key_code FROM menus");
$allMenus = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 3. Cek existing group_menu
$stmt = $pdo->query("SELECT menu_id FROM group_menu WHERE group_id = " . $teacherGroupId);
$existing = $stmt->fetchAll(PDO::FETCH_COLUMN);
echo "Existing: " . implode(", ", $existing) . "\n";

// 4. Menu keys yang mau ditambahkan
$newMenus = ["teacher.academic-year", "teacher.class-promotion", "teacher.lesson-schedule"];

foreach ($newMenus as $key) {
    // Cari menu_id dari key
    $menuId = null;
    foreach ($allMenus as $m) {
        if ($m["key_code"] === $key) { $menuId = $m["id"]; break; }
    }
    
    if ($menuId) {
        $check = in_array($menuId, $existing);
        echo "Key: $menuId ($key) - " . ($check ? "SUDAH" : "BELUM") . "\n";
        if (!$check) {
            $stmt = $pdo->prepare("INSERT INTO group_menu (group_id, menu_id, can_view) VALUES (?, ?, 1)");
            $stmt->execute([$teacherGroupId, $menuId]);
            echo "  ADDED\n";
        }
    } else {
        echo "  $key NOT FOUND\n";
    }
}
echo "DONE\n";