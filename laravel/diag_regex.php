<?php
$s = '        <a class="nav-link {{ request()->is(\'admin\') ? \'active\' : \'\' }}" href="/admin"><span>Dashboard</span></a>';
echo "len=" . strlen($s) . "\n";
echo "strpos <a = " . var_export(strpos($s, '<a'), true) . "\n";
echo "strpos href= = " . var_export(strpos($s, 'href="'), true) . "\n";
echo "strpos <span> = " . var_export(strpos($s, '<span>'), true) . "\n";

$tests = [
    '/<a/',
    '/<a[^>]*href="/',
    '/<a[^>]*href="([^"]*)"/',
    '/<a[^>]*href="([^"]*)"[^>]*>/',
    '/<a[^>]*href="([^"]*)"[^>]*>\s*<span>/',
    '/<a[^>]*href="([^"]*)"[^>]*>\s*<span>([^<]*)/',
    '/<a[^>]*href="([^"]*)"[^>]*>\s*<span>([^<]*)<\/span>/',
];
foreach ($tests as $p) {
    $r = preg_match($p, $s, $m);
    echo str_pad($p, 60) . " => " . var_export($r, true) . " " . json_encode($m) . ($r === false ? " ERR:".preg_last_error_msg() : "") . "\n";
}
