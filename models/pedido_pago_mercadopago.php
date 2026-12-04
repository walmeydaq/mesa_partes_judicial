<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/security_helper.php';
security_session_start();
security_send_headers(false);
header('Content-Type: application/json; charset=utf-8');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'mensaje' => 'Método no permitido.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$usuario = $_SESSION['usuario'] ?? null;
if (!$usuario || empty($usuario['id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'mensaje' => 'Debes iniciar sesión.'], JSON_UNESCAPED_UNICODE);
    exit;
}

security_require_csrf_post(function (string $msg): void {
    http_response_code(403);
    echo json_encode(['ok' => false, 'mensaje' => $msg], JSON_UNESCAPED_UNICODE);
    exit;
});

if (!security_rate_limit('pedido_pago_mp', 20, 60)) {
    http_response_code(429);
    echo json_encode(['ok' => false, 'mensaje' => 'Demasiadas solicitudes.'], JSON_UNESCAPED_UNICODE);
    exit;
}

require __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../includes/mercadopago_helper.php';
require_once __DIR__ . '/../includes/pedido_delivery_helper.php';
require_once __DIR__ . '/../includes/pedido_crear_helper.php';
require_once __DIR__ . '/../includes/credito_helper.php';
require_once __DIR__ . '/../includes/pedido_seguimiento_helper.php';

if (!mercadopago_esta_configurado()) {
    echo json_encode(['ok' => false, 'mensaje' => 'Mercado Pago no está configurado.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$idUsuario = (int) $usuario['id'];
$idPedido = (int) ($_POST['id_pedido'] ?? 0);
$email = trim((string) ($_POST['email'] ?? ($usuario['email'] ?? '')));

try {
    $pdo->beginTransaction();

    if ($idPedido > 0) {
        $stmt = $pdo->prepare(
            'SELECT id_pedido, id_usuario, total, pago_estado, codigo_seguimiento
               FROM pedido WHERE id_pedido = ? LIMIT 1'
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
            $codigo = pedido_normalizar_codigo_seguimiento((string) ($ped['codigo_seguimiento'] ?? '')) ?? '';
            $pdo->commit();
            echo json_encode([
                'ok' => true,
                'ya_pagado' => true,
                'id_pedido' => $idPedido,
                'codigo_seguimiento' => $codigo,
                'redirect_url' => pedido_seguimiento_url($idPedido, $codigo),
                'mensaje' => 'El pedido ya está pagado.',
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
        if ($ped['pago_estado'] !== 'pendiente') {
            throw new RuntimeException('Este pedido no admite pago con Mercado Pago.');
        }
    } else {
        $crear = pedido_crear_desde_sesion_checkout($pdo, $idUsuario);
        if (!$crear['ok']) {
            throw new RuntimeException($crear['mensaje'] ?? 'No se pudo registrar el pedido.');
        }
        $idPedido = (int) $crear['id_pedido'];
        $stmt = $pdo->prepare(
            'SELECT id_pedido, id_usuario, total, pago_estado FROM pedido WHERE id_pedido = ? LIMIT 1'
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

    if ($montoCobro < 1) {
        throw new RuntimeException('Monto mínimo Mercado Pago: S/ 1.00');
    }

    $base = seo_base_url();
    $back = [
        'success' => mercadopago_url_absoluta('/models/mercadopago_retorno.php?origen=pedido&id_pedido=' . $idPedido),
        'failure' => mercadopago_url_absoluta('/pedido_pago.php?id=' . $idPedido . '&mp=failure'),
        'pending' => mercadopago_url_absoluta('/models/mercadopago_retorno.php?origen=pedido&id_pedido=' . $idPedido),
    ];
    $notify = mercadopago_notification_url();

    $pref = mercadopago_crear_preferencia(
        [[
            'title' => 'Pedido #' . $idPedido,
            'quantity' => 1,
            'unit_price' => $montoCobro,
        ]],
        mercadopago_ref_pedido($idPedido),
        $back,
        $notify,
        $email !== '' ? $email : null
    );

    if (!$pref['ok']) {
        throw new RuntimeException($pref['msg'] ?? 'No se pudo crear la preferencia');
    }

    $pdo->prepare(
        "UPDATE pedido
            SET pago_metodo = 'mercadopago',
                mp_preference_id = ?,
                pago_referencia = ?
          WHERE id_pedido = ?"
    )->execute([
        $pref['preference_id'],
        'pref:' . $pref['preference_id'] . ($creditoAplicado > 0 ? ('+CREDITO-' . number_format($creditoAplicado, 2, '.', '')) : ''),
        $idPedido,
    ]);

    $pdo->commit();
    pedido_checkout_limpiar_sesion();

    echo json_encode([
        'ok' => true,
        'id_pedido' => $idPedido,
        'preference_id' => $pref['preference_id'],
        'init_point' => $pref['init_point'],
        'mensaje' => 'Redirigiendo a Mercado Pago…',
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $code = ($e->getMessage() === 'No autorizado.') ? 403 : 500;
    http_response_code($code);
    echo json_encode(['ok' => false, 'mensaje' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
