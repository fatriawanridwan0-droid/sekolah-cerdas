<?php
foreach ([
    [3306, 'root', 'Ari1Mayang2@sari'],
    [3306, 'root', 'Ari1Mayang1#sari'],
    [3307, 'root', 'Ari1Mayang2@sari'],
] as [$port, $u, $p]) {
    try {
        $pdo = new PDO("mysql:host=127.0.0.1;port={$port};dbname=sekolah_cerdas", $u, $p);
        $t = $pdo->query("select count(*) from information_schema.tables where table_schema='sekolah_cerdas'")->fetchColumn();
        $users = $pdo->query("select count(*) from information_schema.tables where table_schema='sekolah_cerdas' and table_name='users'")->fetchColumn();
        echo "{$port}/{$p}: OK tables={$t} users_table=" . ($users ? 'ADA' : 'TIDAK') . "\n";
        if ($users) echo "  users rows=" . $pdo->query('select count(*) from users')->fetchColumn() . "\n";
    } catch (Throwable $e) {
        echo "{$port}/{$p}: GAGAL " . $e->getMessage() . "\n";
    }
}
