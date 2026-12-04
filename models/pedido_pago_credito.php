<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/security_helper.php';
security_session_start();
header('Content-Type: application/json; charset=utf-8');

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

require __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../includes/credito_helper.php';
require_once __DIR__ . '/../includes/pedido_crear_helper.php';
require_once __DIR__ . '/../includes/pedido_delivery_helper.php';
require_once __DIR__ . '/../includes/pedido_seguimiento_helper.php';
require_once __DIR__ . '/../includes/caja_helper.php';

$idUsuario = credito_usuario_id_sesion();
$idPedido = (int) ($_POST['id_pedido'] ?? 0);

try {
    $pdo->beginTransaction();

    if ($idPedido > 0) {
        $stmt = $pdo->prepare(
            "SELECT id_pedido, id_usuario, total, pago_estado FROM pedido WHERE id_pedido = ? LIMIT 1 FOR UPDATE"
        );
        $stmt->execute([$idPedido]);
        $ped = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$ped || (int) $ped['id_usuario'] !== $idUsuario) {
            throw new RuntimeException('Pedido no encontrado.');
        }
        if ($ped['pago_estado'] === 'pagado') {
            $codigo = pedido_normalizar_codigo_seguimiento((string) (
                $pdo->query('SELECT codigo_seguimiento FROM pedido WHERE id_pedido=' . (int) $idPedido)->fetchColumn() ?: ''
            )) ?? '';
            $pdo->commit();
            echo json_encode([
                'ok' => true,
                'mensaje' => 'El pedido ya está pagado.',
                'redirect_url' => pedido_seguimiento_url($idPedido, $codigo),
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
    } else {
        $crear = pedido_crear_desde_sesion_checkout($pdo, $idUsuario);
        if (!$crear['ok']) {
            throw new RuntimeException($crear['mensaje'] ?? 'No se pudo registrar el pedido.');
        }
        $idPedido = (int) $crear['id_pedido'];
        $stmt = $pdo->prepare('SELECT id_pedido, id_usuario, total, pago_estado FROM pedido WHERE id_pedido = ? LIMIT 1 FOR UPDATE');
        $stmt->execute([$idPedido]);
        $ped = $stmt->fetch(PDO::FETCH_ASSOC);
    }

    $total = credito_redondear((float) ($ped['total'] ?? 0));
    $saldo = credito_obtener_saldo($pdo, $idUsuario);
    if ($saldo < $total) {
        throw new RuntimeException('Saldo insuficiente. Disponible: S/ ' . number_format($saldo, 2));
    }

    $deb = credito_debitar_pedido($pdo, $idUsuario, $total, $idPedido);
    if (!$deb['ok']) {
        throw new RuntimeException($deb['mensaje']);
    }

    $pdo->prepare(
        "UPDATE pedido SET pago_estado='pagado', pago_metodo='credito', pago_referencia=? WHERE id_pedido=?"
    )->execute(['CREDITO-' . $idPedido, $idPedido]);

    pedido_delivery_cambiar_estado($pdo, $idPedido, 'pagado', $idUsuario, 'Pago con monedero de tienda');
    pedido_delivery_post_pago_aprobado($pdo, $idPedido, $idUsuario);

    $resCaja = caja_registrar_ingreso_pedido(
        $pdo,
        $idPedido,
        $total,
        'credito',
        'CREDITO-' . $idPedido,
        0,
        'Cobro pedido con monedero #' . $idPedido,
        false
    );
    if (!$resCaja['ok']) {
        throw new RuntimeException($resCaja['msg']);
    }

    pedido_checkout_limpiar_sesion();
    pedido_seguimiento_guardar_acceso_sesion($idPedido);

    $stmtCod = $pdo->prepare('SELECT codigo_seguimiento FROM pedido WHERE id_pedido = ? LIMIT 1');
    $stmtCod->execute([$idPedido]);
    $codigo = pedido_normalizar_codigo_seguimiento((string) ($stmtCod->fetchColumn() ?: '')) ?? '';

    $pdo->commit();
    echo json_encode([
        'ok' => true,
        'mensaje' => 'Pedido confirmado con tu monedero.',
        'id_pedido' => $idPedido,
        'codigo_seguimiento' => $codigo,
        'saldo' => $deb['saldo'] ?? credito_obtener_saldo($pdo, $idUsuario),
        'redirect_url' => pedido_seguimiento_url($idPedido, $codigo),
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(400);
    echo json_encode(['ok' => false, 'mensaje' => $e->getMessage() ?: 'Error al pagar con monedero.'], JSON_UNESCAPED_UNICODE);
}
