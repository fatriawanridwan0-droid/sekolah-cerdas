<?php
/**
 * Validasi path hardcoded di view (href/action) terhadap route URI yang terdaftar.
 * Read-only. Abaikan link eksternal, anchor, #, javascript:, dan asset.
 */
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\File;

$router = $app->make('router');
$patterns = [];
foreach ($router->getRoutes() as $route) {
    foreach ($route->methods() as $m) {
        if (in_array($m, ['GET', 'HEAD', 'POST', 'PUT', 'DELETE'], true)) {
            // preg_quote mengubah {id} -> \{id\}; ganti literal \{...\} dgn placeholder
            $quoted = preg_quote($route->uri(), '#');
            $regex = str_replace('\{[^}]+\}', 'PARAM', $quoted); // tidak dipakai lagi
            $regex = preg_replace('#\\\\\{[^}]+\\\\\}#', 'PARAM', $quoted);
            $patterns[] = '#^' . $regex . '$#';
        }
    }
}
$patterns = array_unique($patterns);

function matchesRoute(string $path, array $patterns): bool {
    // Normalisasi ekspresi blade {{ ... }} -> PARAM
    $path = preg_replace('/\{\{[^}]*\}\}/', 'PARAM', $path);
    $path = trim($path, '/');
    foreach ($patterns as $p) if (preg_match($p, $path)) return true;
    return false;
}

$missing = [];
$files = File::allFiles(__DIR__.'/resources/views');
foreach ($files as $file) {
    if (! str_ends_with($file->getFilename(), '.blade.php')) continue;
    $content = file_get_contents($file->getPathname());
    $rel = str_replace(__DIR__.'\\', '', $file->getPathname());
    // href="..." dan action="..."
    if (preg_match_all('/(?:href|action)="\/([^"#?]*)[^"]*"/', $content, $m)) {
        foreach ($m[1] as $path) {
            $path = trim($path);
            if ($path === '' ) continue;
            if (preg_match('#^(storage|assets|uploads|css|js|images|img|favicon)#', $path)) continue;
            if (! matchesRoute($path, $patterns)) {
                $missing['/' . $path][] = $rel;
            }
        }
    }
    // route berbasis {{ url('...') }} / url("...")
    if (preg_match_all('/url\(\'\/([^\']*)\'\)/', $content, $m2)) {
        foreach ($m2[1] as $path) {
            $path = trim($path, '/');
            if ($path === '') continue;
            if (! matchesRoute($path, $patterns)) $missing['/' . $path][] = $rel;
        }
    }
}

echo 'Route URI terdaftar: ' . count($patterns) . "\n";
if ($missing) {
    echo '=== PATH TIDAK ADA ROUTE (' . count($missing) . ") ===\n";
    ksort($missing);
    foreach ($missing as $path => $uses) {
        echo "  {$path}\n";
        foreach (array_unique($uses) as $f) echo "      <- {$f}\n";
    }
} else {
    echo '=== SEMUA path hardcoded valid ===';
}
echo "\n";
