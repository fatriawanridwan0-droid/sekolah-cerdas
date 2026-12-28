<?php
/**
 * Validasi: semua route('nama') yang dipakai di file blade harus terdaftar di router.
 * Read-only.
 */
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\File;

$router = $app->make('router');
$registered = [];
foreach ($router->getRoutes() as $route) {
    $name = $route->getName();
    if ($name) $registered[$name] = true;
}

$missing = [];
$files = File::allFiles(__DIR__.'/resources/views');
foreach ($files as $file) {
    if ($file->getExtension() !== 'php' && $file->getExtension() !== 'blade.php') continue;
    $content = file_get_contents($file->getPathname());
    if (! preg_match_all("/route\\(\\s*['\"]([^'\"]+)['\"]/", $content, $m)) continue;
    foreach ($m[1] as $name) {
        if (str_contains($name, '*')) continue; // wildcard placeholder
        if (! isset($registered[$name])) {
            $missing[$name][] = str_replace(__DIR__.'\\', '', $file->getPathname());
        }
    }
}

echo 'Route terdaftar: ' . count($registered) . "\n";
echo 'File view: ' . count($files) . "\n\n";
if ($missing) {
    echo '=== ROUTE MISSING (' . count($missing) . ") ===\n";
    foreach ($missing as $name => $uses) {
        echo "  {$name}\n";
        foreach (array_unique($uses) as $f) echo "      <- {$f}\n";
    }
} else {
    echo '=== SEMUA route() di view valid ===';
}
echo "\n";
