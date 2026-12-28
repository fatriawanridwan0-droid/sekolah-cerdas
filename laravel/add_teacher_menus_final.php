<?php
// Script untuk menambahkan menu teacher ke group_menu table
// Dijalankan melalui: C:\xampp\php\php.exe D:\sekolah-cerdas\laravel\add_teacher_menus_final.php

// Pastikan koneksi DB bisa (test_conn.php sudah berhasil)
$pdo = new PDO("mysql:host=127.0.0.1;dbname=sekolah_cerdas","root","Ari1Mayang1#sari");
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Step 1: Dapatkan teacher group ID
echo "=== Step 1: Dapatkan Teacher Group ID ===\n";
$stmt = $pdo->query("SELECT id, code FROM groups WHERE code = 'teacher'");
$teacherGroup = $stmt->fetch(PDO::FETCH_ASSOC);
$teacherGroupId = $teacherGroup['id'];
echo "Teacher Group ID: $teacherGroupId (Code: $teacherGroupCode)\n";

// Step 2: Cek existing group_menu
echo "\n=== Step 2: Cek Existing Group Menu ===\n";
$stmt = $pdo->query("SELECT menu_id FROM group_menu WHERE group_id = $teacherGroupId");
$existing = $stmt->fetchAll(PDO::FETCH_COLUMN);
echo "Existing menu_ids: " . implode(", ", $existing) . "\n";

// Step 3: Tambah menu baru
echo "\n=== Step 3: Tambah Menu Baru ===\n";
$newMenus = ["teacher.academic-year", "teacher.class-promotion", "teacher.lesson-schedule"];

foreach ($newMenus as $key) {
    // Cari menu_id dari key di tabel menus
    $stmt = $pdo->query("SELECT id FROM menus WHERE key_code = '$key'");
    $menu = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($menu) {
        $menuId = $menu['id'];
        $check = in_array($menuId, $existing);
        
        if (!$check) {
            $stmt = $pdo->prepare("INSERT INTO group_menu (group_id, menu_id, can_view) VALUES (?, ?, 1)");
            $stmt->execute([$teacherGroupId, $menuId]);
            echo "✓ ADDED: menu_id=$menuId for key=$key\n";
        } else {
            echo "• SKIP: key=$key sudah ada di group_menu\n";
        }
    } else {
        echo "✗ NOT FOUND: key=$key tidak ada di tabel menus\n";
    }
}

echo "\n=== SELESAI ===\n";
echo "Silakan refresh halaman teacher di browser: http://127.0.0.1:8010/\n";