<?php
/**
 * Add teacher menu entries to group_menu table
 */
$pdo = new PDO("mysql:host=127.0.0.1;dbname=sekolah_cerdas","root","Ari1Mayang1#sari");
$pdo->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);

// 1. Dapatkan group_id teacher
$stmt = $pdo->query("SELECT id, code FROM groups WHERE code = 'teacher'");
$teacherGroup = $stmt->fetch(PDO::FETCH_ASSOC);
$teacherGroupId = $teacherGroup["id"] ?? 0;
echo "Teacher group: " . $teacherGroup["code"] . " => id: " . $teacherGroupId . "\n";

// 2. Dapatkan semua menu
$stmt = $pdo->query("SELECT id, key_code FROM menus");
$allMenus = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 3. Cek existing group_menu untuk teacher group
$stmt = $pdo->query("SELECT menu_id FROM group_menu WHERE group_id = " . $teacherGroupId);
$existing = $stmt->fetchAll(PDO::FETCH_COLUMN);
echo "Existing menu_ids for teacher group: " . implode(", ", $existing) . "\n";

// 4. Menu keys yang mau ditambahkan
$newMenus = ["teacher.academic-year", "teacher.class-promotion", "teacher.lesson-schedule"];

echo "\n--- Processing new menus ---\n";

foreach ($newMenus as $key) {
    // Cari menu_id dari key
    $menuId = null;
    foreach ($allMenus as $m) {
        if ($m["key_code"] === $key) {
            $menuId = $m["id"];
            break;
        }
    }
    
    if ($menuId) {
        // Cek sudah ada belum
        $check = in_array($menuId, $existing);
        echo "Menu: $menuId ($key) - " . ($check ? "SUDAH ADA" : "BELUM ADA - AKAN DITAMBAH") . "\n";
        
        if (!$check) {
            $pdo->query("INSERT INTO group_menu (group_id, menu_id, can_view) VALUES (" . $teacherGroupId . ", $menuId, 1)");
            echo "  -> DITAMBAHKAN ke group_menu (group_id=$teacherGroupId, menu_id=$menuId)\n";
        } else {
            echo "  -> Sudah ada, tidak ditambah\n";
        }
    } else {
        echo "  -> Menu key $key TIDAK DITEMUKAN di tabel menus\n";
    }
}

echo "\nSelesai menambahkan menu untuk guru.\n";
'