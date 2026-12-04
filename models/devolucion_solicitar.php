<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/security_helper.php';
security_session_start();

if (!isset($_SESSION['usuario'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'mensaje' => 'Debes iniciar sesión.'], JSON_UNESCAPED_UNICODE);
    exit;
}
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'mensaje' => 'Método no permitido.'], JSON_UNESCAPED_UNICODE);
    exit;
}

security_require_csrf_post(function (string $msg): void {
    http_response_code(403);
    echo json_encode(['ok' => false, 'mensaje' => $msg], JSON_UNESCAPED_UNICODE);
    exit;
});

if (!security_rate_limit('devolucion_solicitar', 5, 300)) {
    http_response_code(429);
    echo json_encode(['ok' => false, 'mensaje' => 'Demasiadas solicitudes. Intenta más tarde.'], JSON_UNESCAPED_UNICODE);
    exit;
}

require __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../includes/credito_helper.php';
require_once __DIR__ . '/../includes/image_upload_helper.php';

$idUsuario = credito_usuario_id_sesion();
$idPedido = (int) ($_POST['id_pedido'] ?? 0);
$idPedidoDet = (int) ($_POST['id_pedido_det'] ?? 0);
$cantidad = max(1, (int) ($_POST['cantidad'] ?? 1));
$motivo = trim((string) ($_POST['motivo'] ?? ''));

if ($idPedido <= 0 || $idPedidoDet <= 0) {
    echo json_encode(['ok' => false, 'mensaje' => 'Pedido o producto inválido.'], JSON_UNESCAPED_UNICODE);
    exit;
}
if ($motivo === '' || mb_strlen($motivo) < 10) {
    echo json_encode(['ok' => false, 'mensaje' => 'Describe el motivo (mínimo 10 caracteres).'], JSON_UNESCAPED_UNICODE);
    exit;
}
if (empty($_FILES['evidencia'])) {
    echo json_encode(['ok' => false, 'mensaje' => 'Adjunta al menos una foto de evidencia.'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $pdo->beginTransaction();

    $stmtPed = $pdo->prepare(
        "SELECT id_pedido, id_usuario, estado, fecha_actualizacion
         FROM pedido WHERE id_pedido = ? LIMIT 1 FOR UPDATE"
    );
    $stmtPed->execute([$idPedido]);
    $ped = $stmtPed->fetch(PDO::FETCH_ASSOC);
    if (!$ped || (int) $ped['id_usuario'] !== $idUsuario) {
        throw new RuntimeException('Pedido no encontrado.');
    }
    if ((string) ($ped['estado'] ?? '') !== 'entregado') {
        throw new RuntimeException('Solo puedes solicitar devolución de pedidos entregados.');
    }

    $fechaEntrega = strtotime((string) ($ped['fecha_actualizacion'] ?? ''));
    if ($fechaEntrega && (time() - $fechaEntrega) > CREDITO_DEVOLUCION_DIAS * 86400) {
        throw new RuntimeException('El plazo de ' . CREDITO_DEVOLUCION_DIAS . ' días para devoluciones ha vencido.');
    }

    $stmtDet = $pdo->prepare(
        "SELECT pd.id_pedido_det, pd.cantidad, pd.precio_unitario, pd.total, pd.id_asociado, pr.nombre
         FROM pedido_detalle pd
         JOIN producto pr ON pr.id_producto = pd.id_producto
         WHERE pd.id_pedido_det = ? AND pd.id_pedido = ? LIMIT 1"
    );
    $stmtDet->execute([$idPedidoDet, $idPedido]);
    $det = $stmtDet->fetch(PDO::FETCH_ASSOC);
    if (!$det) {
        throw new RuntimeException('Línea de pedido no encontrada.');
    }
    if ($cantidad > (int) $det['cantidad']) {
        throw new RuntimeException('Cantidad inválida.');
    }

    $stmtDup = $pdo->prepare(
        "SELECT COUNT(*) FROM pedido_devolucion
         WHERE id_pedido_det = ? AND estado NOT IN ('rechazada','acreditada')"
    );
    $stmtDup->execute([$idPedidoDet]);
    if ((int) $stmtDup->fetchColumn() > 0) {
        throw new RuntimeException('Ya existe una solicitud activa para este producto.');
    }

    $montoCredito = credito_monto_devolucion_producto((float) $det['precio_unitario'], $cantidad);

    $up = image_upload_procesar($_FILES['evidencia'], 'img/devoluciones', 'dev_' . $idPedido . '_', 1200, 5 * 1024 * 1024);
    if (!$up['ok']) {
        throw new RuntimeException($up['msg']);
    }

    $stmtIns = $pdo->prepare(
        "INSERT INTO pedido_devolucion
            (id_usuario, id_pedido, id_pedido_det, id_asociado, tipo, cantidad, monto_credito, motivo, evidencia_url, estado)
         VALUES (?, ?, ?, ?, 'devolucion_cliente', ?, ?, ?, ?, 'pendiente')"
    );
    $stmtIns->execute([
        $idUsuario,
        $idPedido,
        $idPedidoDet,
        $det['id_asociado'] !== null ? (int) $det['id_asociado'] : null,
        $cantidad,
        $montoCredito,
        mb_substr($motivo, 0, 500),
        (string) ($up['db_url'] ?? ''),
    ]);
    $idDevolucion = (int) $pdo->lastInsertId();

    $pdo->commit();
    echo json_encode([
        'ok' => true,
        'mensaje' => 'Solicitud enviada. Tras aprobación y recogida, el monto se abonará a tu monedero (sin reembolso en efectivo).',
        'id_devolucion' => $idDevolucion,
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(400);
    echo json_encode(['ok' => false, 'mensaje' => $e->getMessage() ?: 'Error al enviar solicitud.'], JSON_UNESCAPED_UNICODE);
}
