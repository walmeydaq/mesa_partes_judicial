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

require __DIR__ . '/../includes/culqi_helper.php';

require __DIR__ . '/../includes/pedido_delivery_helper.php';

require __DIR__ . '/../includes/pedido_crear_helper.php';

require_once __DIR__ . '/../includes/credito_helper.php';



$idUsuario = (int) $usuario['id'];

$idPedido  = (int) ($_POST['id_pedido'] ?? 0);

$token     = trim((string) ($_POST['token_culqi'] ?? ''));

$email     = trim((string) ($_POST['email'] ?? ($usuario['email'] ?? '')));



if ($token === '') {

    echo json_encode(['ok' => false, 'mensaje' => 'Faltan datos del pago.'], JSON_UNESCAPED_UNICODE);

    exit;

}



try {

    $pdo->beginTransaction();



    if ($idPedido > 0) {

        $stmt = $pdo->prepare(

            "SELECT id_pedido, id_usuario, total, pago_estado, estado

               FROM pedido WHERE id_pedido = ? LIMIT 1"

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

        if ($ped['pago_estado'] === 'pagado') {

            $stmtCod = $pdo->prepare('SELECT codigo_seguimiento FROM pedido WHERE id_pedido = ? LIMIT 1');
            $stmtCod->execute([$idPedido]);
            $codigoSeguimiento = pedido_normalizar_codigo_seguimiento((string) ($stmtCod->fetchColumn() ?: '')) ?? '';

            $pdo->commit();

            echo json_encode([

                'ok' => true,

                'id_pedido' => $idPedido,

                'codigo_seguimiento' => $codigoSeguimiento,

                'redirect_url' => pedido_seguimiento_url($idPedido, $codigoSeguimiento),

                'mensaje' => 'El pedido ya está pagado.',

            ], JSON_UNESCAPED_UNICODE);

            exit;

        }

        if ($ped['pago_estado'] !== 'pendiente') {

            throw new RuntimeException('Este pedido no admite pago con tarjeta.');

        }

    } else {

        $crear = pedido_crear_desde_sesion_checkout($pdo, $idUsuario);

        if (!$crear['ok']) {

            throw new RuntimeException($crear['mensaje'] ?? 'No se pudo registrar el pedido.');

        }

        $idPedido = (int) $crear['id_pedido'];

        $stmt = $pdo->prepare(

            "SELECT id_pedido, id_usuario, total, pago_estado, estado

               FROM pedido WHERE id_pedido = ? LIMIT 1"

        );

        $stmt->execute([$idPedido]);

        $ped = $stmt->fetch(PDO::FETCH_ASSOC);

    }



    $totalPed = credito_redondear((float) ($ped['total'] ?? 0));
    $usarCredito = isset($_POST['usar_credito']) && (string) $_POST['usar_credito'] === '1';
    $creditoAplicado = 0.0;
    $montoCobro = $totalPed;

    if ($usarCredito) {
        $ap = credito_aplicar_al_pedido($pdo, $idUsuario, $idPedido, $totalPed);
        if (!$ap['ok']) {
            throw new RuntimeException($ap['mensaje']);
        }
        $creditoAplicado = (float) ($ap['aplicado'] ?? 0);
        $montoCobro = credito_redondear((float) ($ap['restante'] ?? $totalPed));
    }

    if ($montoCobro <= 0) {
        throw new RuntimeException('El pedido ya está cubierto con monedero. Usa pago con monedero.');
    }

    $monto = (int) round($montoCobro * 100);

    if ($monto < 300) {

        throw new RuntimeException('Monto mínimo Culqi: S/ 3.00');

    }



    $resp = culqi_crear_cargo($token, $monto, $email !== '' ? $email : 'cliente@delivery.local', [

        'id_pedido'   => (string) $idPedido,

        'descripcion' => 'Pedido #' . $idPedido,

    ]);



    if (!$resp['ok']) {
        if ($idPedido > 0) {
            $pdo->prepare("UPDATE pedido SET pago_estado='rechazado' WHERE id_pedido=?")
                ->execute([$idPedido]);
            $pdo->commit();
            echo json_encode(['ok' => false, 'mensaje' => 'Pago rechazado: ' . $resp['msg']], JSON_UNESCAPED_UNICODE);
            exit;
        }
        throw new RuntimeException('Pago rechazado: ' . $resp['msg']);
    }

    $chargeId = (string) ($resp['charge']['id'] ?? '');
    $pagoMetodo = $creditoAplicado > 0 ? 'culqi' : 'culqi';
    $pagoRef = $chargeId . ($creditoAplicado > 0 ? ('+CREDITO-' . number_format($creditoAplicado, 2, '.', '')) : '');

    $pdo->prepare(
        "UPDATE pedido
            SET pago_estado='pagado', pago_metodo=?,
                culqi_token=NULL, culqi_charge_id=?, pago_referencia=?
          WHERE id_pedido=?"
    )->execute([$pagoMetodo, $chargeId, $pagoRef, $idPedido]);



    pedido_delivery_cambiar_estado($pdo, $idPedido, 'pagado', $idUsuario, 'Pago Culqi aprobado');

    pedido_delivery_post_pago_aprobado($pdo, $idPedido, $idUsuario);

    $resCaja = caja_registrar_ingreso_pedido(
        $pdo,
        $idPedido,
        (float) $ped['total'],
        'culqi',
        $chargeId,
        0,
        'Cobro pedido Culqi #' . $idPedido,
        false
    );
    if (!$resCaja['ok']) {
        throw new RuntimeException($resCaja['msg']);
    }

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

        'mensaje' => 'Pago aprobado',

        'charge_id' => $chargeId,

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

