<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/config_load.php';
require_once __DIR__ . '/../includes/pwa_helper.php';

if (!pwa_esta_activa($webConfig)) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'PWA no activa';
    exit;
}

$allowedSizes = [192, 512];
$size = (int) ($_GET['size'] ?? 192);
if (!in_array($size, $allowedSizes, true)) {
    http_response_code(400);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Tamaño no válido';
    exit;
}

$maskable = isset($_GET['maskable']) && (string) $_GET['maskable'] === '1';

$cacheDir = dirname(__DIR__) . '/img/pwa';
if (!is_dir($cacheDir)) {
    @mkdir($cacheDir, 0755, true);
}

$cacheFile = $cacheDir . '/icon-' . $size . ($maskable ? '-maskable' : '') . '-v3.png';
$logoPath = pwa_resolve_icon_path($webConfig);

if ($logoPath !== null && is_file($cacheFile) && filemtime($cacheFile) >= filemtime($logoPath)) {
    header('Content-Type: image/png');
    header('Cache-Control: public, max-age=604800, immutable');
    header('X-Content-Type-Options: nosniff');
    readfile($cacheFile);
    exit;
}

if ($logoPath !== null) {
    $png = pwa_render_icon_png($logoPath, $size, $maskable);
    if ($png !== null) {
        @file_put_contents($cacheFile, $png);
        header('Content-Type: image/png');
        header('Cache-Control: public, max-age=604800');
        header('X-Content-Type-Options: nosniff');
        echo $png;
        exit;
    }

    $ext = strtolower(pathinfo($logoPath, PATHINFO_EXTENSION));
    $mime = match ($ext) {
        'png' => 'image/png',
        'jpg', 'jpeg' => 'image/jpeg',
        'webp' => 'image/webp',
        'gif' => 'image/gif',
        default => null,
    };
    if ($mime !== null) {
        header('Content-Type: ' . $mime);
        header('Cache-Control: public, max-age=86400');
        header('X-Content-Type-Options: nosniff');
        readfile($logoPath);
        exit;
    }
}

http_response_code(404);
header('Content-Type: text/plain; charset=utf-8');
echo 'Icono no disponible';
