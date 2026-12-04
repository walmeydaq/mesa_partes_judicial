<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/security_helper.php';
security_session_start();
security_send_headers(false);
header('Content-Type: application/json; charset=utf-8');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'msg' => 'Método no permitido'], JSON_UNESCAPED_UNICODE);
    exit;
}

security_require_csrf_post(function (string $msg): void {
    http_response_code(403);
    echo json_encode(['ok' => false, 'msg' => $msg], JSON_UNESCAPED_UNICODE);
    exit;
});

if (!security_rate_limit('pwa_instalacion', 10, 60)) {
    http_response_code(429);
    echo json_encode(['ok' => false, 'msg' => 'Demasiadas solicitudes. Intente más tarde.'], JSON_UNESCAPED_UNICODE);
    exit;
}

require __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../includes/pwa_helper.php';
require_once __DIR__ . '/../includes/visita_helper.php';

$config = $pdo->query('SELECT pwa_activo FROM configuracion WHERE id = 1 LIMIT 1')->fetch(PDO::FETCH_ASSOC);
if (!$config || (int) ($config['pwa_activo'] ?? 0) !== 1) {
    echo json_encode(['ok' => false, 'msg' => 'PWA no activa'], JSON_UNESCAPED_UNICODE);
    exit;
}

$deviceId = trim((string) ($_POST['device_id'] ?? ''));
$origen = trim((string) ($_POST['origen'] ?? 'standalone'));
$plataforma = trim((string) ($_POST['plataforma'] ?? 'otro'));
$navegador = trim((string) ($_POST['navegador'] ?? ''));

if ($deviceId === '' || strlen($deviceId) > 128) {
    echo json_encode(['ok' => false, 'msg' => 'device_id inválido'], JSON_UNESCAPED_UNICODE);
    exit;
}

$deviceHash = pwa_device_hash_desde_id($deviceId);
$idUsuario = visita_usuario_sesion_id();

try {
    $resultado = pwa_registrar_instalacion($pdo, $deviceHash, $origen, $plataforma, $idUsuario, $navegador);
    echo json_encode([
        'ok' => true,
        'registrada' => $resultado['registrada'],
        'total' => $resultado['total'],
    ], JSON_UNESCAPED_UNICODE);
} catch (InvalidArgumentException $e) {
    echo json_encode(['ok' => false, 'msg' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    security_json_error($e, 500, 'Error al registrar instalación');
}
