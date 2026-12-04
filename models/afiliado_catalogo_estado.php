<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
date_default_timezone_set('America/Lima');

require __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../includes/client_ip.php';
require_once __DIR__ . '/../includes/rate_limiter.php';
require_once __DIR__ . '/../includes/directorio_catalogo_helper.php';
require_once __DIR__ . '/../includes/directorio_plan_helper.php';

$rl = rate_limit_hit('afiliado_catalogo_estado', client_ip(), 30, 60);
if ($rl['blocked']) {
    http_response_code(429);
    echo json_encode(['ok' => false, 'error' => 'Demasiadas solicitudes']);
    exit;
}

$slug = trim((string) ($_GET['slug'] ?? ''));
if ($slug === '') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Slug requerido']);
    exit;
}

try {
    $st = $pdo->prepare(directorio_afiliado_select_base() . " WHERE a.estado = 'activo' AND a.slug = ? LIMIT 1");
    $st->execute([$slug]);
    $afiliadoRow = $st->fetch(PDO::FETCH_ASSOC);

    if (!$afiliadoRow || !directorio_catalogo_publico_habilitado($pdo, $afiliadoRow)) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'error' => 'No disponible']);
        exit;
    }

    $estado = directorio_catalogo_estado_publico($pdo, $afiliadoRow);
    echo json_encode([
        'ok' => true,
        'abierto' => $estado['abierto'],
        'estado_texto' => $estado['estado_texto'],
        'puede_enviar_pedido' => $estado['puede_enviar_pedido'],
        'pedido_activo' => $estado['pedido_activo'],
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Error']);
}
