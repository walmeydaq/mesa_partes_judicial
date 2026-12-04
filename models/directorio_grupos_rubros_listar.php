<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

require __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../includes/cache_helper.php';
require_once __DIR__ . '/../includes/directorio_rubro_grupo_helper.php';

$soloPortada = isset($_GET['portada']) && $_GET['portada'] === '1';
$cacheKey = $soloPortada ? 'directorio_grupos_rubros:portada:v1' : 'directorio_grupos_rubros:v2';
$cacheTtl = $soloPortada ? 300 : 600;

// Portada: caché solo en servidor (se invalida al guardar en admin). Sin caché en navegador.
if ($soloPortada) {
    if (!headers_sent()) {
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
    }
} else {
    cache_send_public_headers($cacheTtl);
}

try {
    $response = cache_remember($cacheKey, $cacheTtl, static function () use ($pdo, $soloPortada): array {
        return [
            'ok' => true,
            'items' => directorio_grupos_rubros_listar_activos($pdo, $soloPortada),
        ];
    });
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Error al cargar grupos de rubros']);
}
