<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/security_helper.php';
header('Content-Type: application/json; charset=utf-8');

security_session_start();

require __DIR__ . '/../core/db.php';
require __DIR__ . '/../includes/culqi_helper.php';

try {
    $envios = $pdo->query(
        "SELECT id_envio_tipo, nombre, minutos_envio, descripcion_envio, inmediato
           FROM envio_tipos WHERE estado = 'activo' ORDER BY minutos_envio ASC"
    )->fetchAll(PDO::FETCH_ASSOC);

    $cfg = $pdo->query(
        "SELECT qr_yape, qr_plin, numero_yape, numero_plin, radio_max_km
           FROM configuracion LIMIT 1"
    )->fetch(PDO::FETCH_ASSOC) ?: [];

    echo json_encode([
        'ok' => true,
        'envios' => $envios,
        'pagos' => [
            'qr_yape'      => $cfg['qr_yape'] ?? null,
            'qr_plin'      => $cfg['qr_plin'] ?? null,
            'numero_yape'  => $cfg['numero_yape'] ?? null,
            'numero_plin'  => $cfg['numero_plin'] ?? null,
            'radio_max_km' => $cfg['radio_max_km'] ?? 12,
        ],
        'culqi' => [
            'configurado' => culqi_esta_configurado(),
            'public_key'  => culqi_get_public_key(),
        ],
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'mensaje' => 'Error: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
