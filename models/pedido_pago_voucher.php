<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/security_helper.php';

header('Content-Type: application/json; charset=utf-8');



security_session_start();



$usuario = $_SESSION['usuario'] ?? null;

if (!$usuario || empty($usuario['id'])) {

    http_response_code(401);

    echo json_encode(['ok' => false, 'mensaje' => 'Debes iniciar sesión.'], JSON_UNESCAPED_UNICODE);

    exit;

}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    http_response_code(405);

    echo json_encode(['ok' => false, 'mensaje' => 'Método no permitido.'], JSON_UNESCAPED_UNICODE);

    exit;

}



$tokenPost    = (string) ($_POST['csrf_token'] ?? '');

$tokenSession = (string) ($_SESSION['csrf_token'] ?? '');

if ($tokenSession === '' || !hash_equals($tokenSession, $tokenPost)) {

    http_response_code(403);

    echo json_encode(['ok' => false, 'mensaje' => 'Sesión inválida (CSRF).'], JSON_UNESCAPED_UNICODE);

    exit;

}



require __DIR__ . '/../core/db.php';

require __DIR__ . '/../includes/image_upload_helper.php';

require __DIR__ . '/../includes/pedido_delivery_helper.php';

require __DIR__ . '/../includes/pedido_crear_helper.php';

require_once __DIR__ . '/../includes/credito_helper.php';

$idUsuario  = (int) $usuario['id'];
$idPedido   = (int) ($_POST['id_pedido'] ?? 0);

$metodoPago = (string) ($_POST['metodo'] ?? 'yape');

$referencia = trim((string) ($_POST['referencia'] ?? ''));



$validos = ['yape', 'plin', 'transferencia', 'efectivo'];

if (!in_array($metodoPago, $validos, true)) {

    echo json_encode(['ok' => false, 'mensaje' => 'Método de pago no válido.'], JSON_UNESCAPED_UNICODE);

    exit;

}

if (empty($_FILES['voucher'])) {

    echo json_encode(['ok' => false, 'mensaje' => 'Debes adjuntar la captura del voucher.'], JSON_UNESCAPED_UNICODE);

    exit;

}



try {

    $pdo->beginTransaction();



    if ($idPedido > 0) {

        $stmt = $pdo->prepare(

            "SELECT id_pedido, id_usuario, pago_estado FROM pedido WHERE id_pedido = ? LIMIT 1"

        );

        $stmt->execute([$idPedido]);

        $ped = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$ped) {

            throw new RuntimeException('Pedido no encontrado.');

        }

        if ((int) $ped['id_usuario'] !== $idUsuario) {

            http_response_code(403);

            throw new RuntimeException('No autorizado.');

        }

        if ($ped['pago_estado'] !== 'pendiente') {

            throw new RuntimeException('Este pedido ya no admite envío de voucher.');

        }

    } else {

        $crear = pedido_crear_desde_sesion_checkout($pdo, $idUsuario);

        if (!$crear['ok']) {

            throw new RuntimeException($crear['mensaje'] ?? 'No se pudo registrar el pedido.');

        }

        $idPedido = (int) $crear['id_pedido'];

    }

    $stmtTot = $pdo->prepare('SELECT total, pago_estado FROM pedido WHERE id_pedido = ? LIMIT 1');
    $stmtTot->execute([$idPedido]);
    $pedTot = $stmtTot->fetch(PDO::FETCH_ASSOC) ?: [];
    $totalPed = credito_redondear((float) ($pedTot['total'] ?? 0));
    $usarCredito = isset($_POST['usar_credito']) && (string) $_POST['usar_credito'] === '1';
    $creditoAplicado = 0.0;
    $montoVoucher = $totalPed;

    if ($usarCredito) {
        $ap = credito_aplicar_al_pedido($pdo, $idUsuario, $idPedido, $totalPed);
        if (!$ap['ok']) {
            throw new RuntimeException($ap['mensaje']);
        }
        $creditoAplicado = (float) ($ap['aplicado'] ?? 0);
        $montoVoucher = credito_redondear((float) ($ap['restante'] ?? $totalPed));
    }

    if ($montoVoucher <= 0) {
        throw new RuntimeException('El pedido ya está cubierto con monedero.');
    }



    $up = image_upload_procesar($_FILES['voucher'], 'img/vouchers', 'vch_' . $idPedido . '_', 1200, 5 * 1024 * 1024);

    if (!$up['ok']) {

        throw new RuntimeException($up['msg']);

    }

    $rutaVoucher = (string) ($up['db_url'] ?? '');



    $refFinal = $referencia !== '' ? $referencia : null;
    if ($creditoAplicado > 0) {
        $refFinal = trim(($refFinal ? $refFinal . ' · ' : '') . 'Monedero S/ ' . number_format($creditoAplicado, 2) . ' · Voucher S/ ' . number_format($montoVoucher, 2));
    }

    $pdo->prepare(

        "UPDATE pedido

            SET pago_estado='en_revision', pago_metodo=?, pago_referencia=?,

                voucher_url=?

          WHERE id_pedido=?"

    )->execute([$metodoPago, $refFinal, $rutaVoucher, $idPedido]);



    pedido_delivery_registrar_log(

        $pdo,

        $idPedido,

        'pendiente_pago',

        $idUsuario,

        'El pedido fue enviado para revisión de pago'

    );



    $stmtCod = $pdo->prepare('SELECT codigo_seguimiento FROM pedido WHERE id_pedido = ? LIMIT 1');
    $stmtCod->execute([$idPedido]);
    $codigoSeguimiento = pedido_normalizar_codigo_seguimiento((string) ($stmtCod->fetchColumn() ?: '')) ?? '';

    $pdo->commit();

    pedido_checkout_limpiar_sesion();
    pedido_seguimiento_guardar_acceso_sesion($idPedido);

    echo json_encode([

        'ok' => true,

        'id_pedido' => $idPedido,

        'codigo_seguimiento' => $codigoSeguimiento,

        'redirect_url' => pedido_seguimiento_url($idPedido, $codigoSeguimiento),

        'mensaje' => 'Voucher recibido. Quedará en revisión hasta aprobación.',

        'voucher_url' => $rutaVoucher,

    ], JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {

        $pdo->rollBack();

    }

    $code = ($e->getMessage() === 'No autorizado.') ? 403 : 500;

    if ($code === 403) {

        http_response_code(403);

    } else {

        http_response_code(500);

    }

    echo json_encode(['ok' => false, 'mensaje' => $e->getMessage()], JSON_UNESCAPED_UNICODE);

}

