<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/security_helper.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

security_session_start();

$usuario = $_SESSION['usuario'] ?? null;
if (!$usuario || empty($usuario['id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'mensaje' => 'Debes iniciar sesión.'], JSON_UNESCAPED_UNICODE);
    exit;
}

require __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../includes/pedido_seguimiento_helper.php';

$idUsuario = (int) $usuario['id'];
$estadosIn = pedido_estados_en_transito_sql_in();

try {
    $sql = "SELECT p.id_pedido, p.codigo_seguimiento, p.estado, p.pago_estado,
                   p.total, p.fecha_pedido, p.tipo_entrega
              FROM pedido p
             WHERE p.id_usuario = ?
               AND p.estado IN ($estadosIn)
             ORDER BY p.fecha_pedido DESC
             LIMIT 50";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$idUsuario]);
    $pedidos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'ok' => true,
        'pedidos' => $pedidos,
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'mensaje' => 'No se pudo cargar tus pedidos.'], JSON_UNESCAPED_UNICODE);
}
