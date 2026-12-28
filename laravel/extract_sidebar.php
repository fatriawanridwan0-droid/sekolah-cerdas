<?php
// Ekstrak pasangan (key, href, label) dari sidebar app.blade.php (parsing string, tanpa regex)
$path = __DIR__.'/resources/views/layouts/app.blade.php';
$lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

$cur = null;
$out = [];
foreach ($lines as $line) {
    if (preg_match("/shouldShowMenu\(auth\(\)->user\(\), '([^']+)'/", $line, $m)) {
        $cur = $m[1];
        continue;
    }
    if ($cur === null) {
        continue;
    }
    $h = strpos($line, 'href="');
    $sp = strpos($line, '<span>');
    if ($h !== false && $sp !== false && $sp > $h) {
        $hrefEnd = strpos($line, '"', $h + 6);
        $href = substr($line, $h + 6, $hrefEnd - ($h + 6));
        $labelEnd = strpos($line, '</span>', $sp);
        $label = trim(substr($line, $sp + 6, $labelEnd - ($sp + 6)));
        $out[] = [$cur, $href, $label];
        $cur = null;
    } elseif (strpos($line, '@endcan') !== false || strpos($line, '@endif') !== false) {
        $cur = null;
    }
}

foreach ($out as $r) {
    echo str_pad($r[0], 30) . ' | ' . str_pad($r[1], 42) . ' | ' . $r[2] . "\n";
}
echo '--- jumlah: ' . count($out) . "\n";
