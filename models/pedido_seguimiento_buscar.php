<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/security_helper.php';
header('Content-Type: application/json; charset=utf-8');

security_session_start();

require __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../includes/pedido_seguimiento_helper.php';

$idPedido = (int) ($_POST['id_pedido'] ?? $_GET['id_pedido'] ?? 0);
$codigo = (string) ($_POST['codigo'] ?? $_GET['codigo'] ?? '');

try {
    $ped = pedido_obtener_por_id_y_codigo($pdo, $idPedido, $codigo);
    if (!$ped) {
        echo json_encode([
            'ok' => false,
            'mensaje' => 'Pedido no encontrado.',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    echo json_encode([
        'ok' => true,
        'id_pedido' => $idPedido,
        'redirect' => pedido_seguimiento_url(
            $idPedido,
            (string) ($ped['codigo_seguimiento'] ?? '')
        ),
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'mensaje' => 'Pedido no encontrado.',
    ], JSON_UNESCAPED_UNICODE);
}
