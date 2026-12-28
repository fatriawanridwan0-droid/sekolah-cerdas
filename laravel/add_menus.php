<?php
// Database connection
$pdo = new PDO("mysql:host=127.0.0.1;dbname=sekolah_cerdas", "root", "Ari1Mayang1#sari");
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Step 1: Get teacher group ID using prepare statement
$stmt = $pdo->prepare("SELECT id FROM groups WHERE code = ?");
$stmt->execute(["teacher"]);
$teacherGroup = $stmt->fetch(PDO::FETCH_ASSOC);
$teacherGroupId = $teacherGroup["id"];
echo "Teacher group ID: $teacherGroupId\n";

// Step 2: Get all menu keys
$stmt = $pdo->query("SELECT id, key_code FROM menus");
$allMenus = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Step 3: Get existing group_menu entries for teacher group
$stmt = $pdo->prepare("SELECT menu_id FROM group_menu WHERE group_id = ?");
$stmt->execute([$teacherGroupId]);
$existing = $stmt->fetchAll(PDO::FETCH_COLUMN);
echo "Existing menu_ids: " . implode(", ", $existing) . "\n";

// Step 4: New menu keys to add
$newMenus = ["teacher.academic-year", "teacher.class-promotion", "teacher.lesson-schedule"];

echo "\nProcessing new menus...\n";

foreach ($newMenus as $key) {
    // Find menu_id from key
    $menuId = null;
    foreach ($allMenus as $m) {
        if ($m["key_code"] === $key) {
            $menuId = $m["id"];
            break;
        }
    }
    
    if ($menuId) {
        // Check if already exists
        $check = in_array($menuId, $existing);
        echo "Menu $menuId ($key): " . ($check ? "SUDAH ADA" : "BELUM ADA - AKAN DITAMBAH") . "\n";
        
        if (!$check) {
            // Insert into group_menu
            $stmt = $pdo->prepare("INSERT INTO group_menu (group_id, menu_id, can_view) VALUES (?, ?, 1)");
            $stmt->execute([$teacherGroupId, $menuId]);
            echo "  -> BERHASIL DITAMBAHKAN\n";
        } else {
            echo "  -> Sudah ada, tidak ditambah\n";
        }
    } else {
        echo "  -> Menu key $key TIDAK DITEMUKAN\n";
    }
}

echo "\nSelesai. Silakan refresh halaman teacher di browser.\n";