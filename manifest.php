<?php
declare(strict_types=1);

require_once __DIR__ . '/core/config_load.php';
require_once __DIR__ . '/includes/pwa_helper.php';

header('Content-Type: application/manifest+json; charset=utf-8');
header('Cache-Control: no-cache, must-revalidate');
header('X-Content-Type-Options: nosniff');

if (!pwa_esta_activa($webConfig)) {
    http_response_code(404);
    echo json_encode(['name' => ''], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$manifest = pwa_build_manifest($webConfig);

echo json_encode(
    $manifest,
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
);
