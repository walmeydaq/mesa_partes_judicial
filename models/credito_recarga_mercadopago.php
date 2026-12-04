<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/security_helper.php';
security_session_start();
security_send_headers(false);
header('Content-Type: application/json; charset=utf-8');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'mensaje' => 'MÃ©todo no permitido.'], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!isset($_SESSION['usuario'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'mensaje' => 'Debes iniciar sesiÃ³n.'], JSON_UNESCAPED_UNICODE);
    exit;
}

security_require_csrf_post(function (string $msg): void {
    http_response_code(403);
    echo json_encode(['ok' => false, 'mensaje' => $msg], JSON_UNESCAPED_UNICODE);
    exit;
});

if (!security_rate_limit('credito_recarga_mp', 10, 60)) {
    http_response_code(429);
    echo json_encode(['ok' => false, 'mensaje' => 'Demasiadas solicitudes.'], JSON_UNESCAPED_UNICODE);
    exit;
}

require __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../includes/mercadopago_helper.php';
require_once __DIR__ . '/../includes/credito_helper.php';

if (!mercadopago_esta_configurado()) {
    echo json_encode(['ok' => false, 'mensaje' => 'Mercado Pago no estÃ¡ configurado.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$idUsuario = credito_usuario_id_sesion();
$monto = credito_redondear((float) ($_POST['monto'] ?? 0));
$email = trim((string) ($_POST['email'] ?? ($_SESSION['usuario']['email'] ?? '')));

if ($monto < CREDITO_RECARGA_MIN || $monto > CREDITO_RECARGA_MAX) {
    echo json_encode([
        'ok' => false,
        'mensaje' => 'Monto entre S/ ' . CREDITO_RECARGA_MIN . ' y S/ ' . CREDITO_RECARGA_MAX . '.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $pdo->beginTransaction();

    $stmtIns = $pdo->prepare(
        "INSERT INTO credito_recarga (id_usuario, monto, pago_metodo, pago_estado)
         VALUES (?, ?, 'mercadopago', 'pendiente')"
    );
    $stmtIns->execute([$idUsuario, $monto]);
    $idRecarga = (int) $pdo->lastInsertId();

    $back = [
        'success' => mercadopago_url_absoluta('/models/mercadopago_retorno.php?origen=recarga&id_recarga=' . $idRecarga),
        'failure' => mercadopago_url_absoluta('/cuenta/mi_monedero?mp=failure'),
        'pending' => mercadopago_url_absoluta('/models/mercadopago_retorno.php?origen=recarga&id_recarga=' . $idRecarga),
    ];
    $notify = mercadopago_notification_url();

    $pref = mercadopago_crear_preferencia(
        [[
            'title' => 'Recarga monedero #' . $idRecarga,
            'quantity' => 1,
            'unit_price' => $monto,
        ]],
        mercadopago_ref_recarga($idRecarga),
        $back,
        $notify,
        $email !== '' ? $email : null
    );

    if (!$pref['ok']) {
        throw new RuntimeException($pref['msg'] ?? 'No se pudo crear la preferencia');
    }

    $pdo->prepare(
        'UPDATE credito_recarga SET mp_preference_id = ?, pago_referencia = ? WHERE id_recarga = ?'
    )->execute([$pref['preference_id'], 'pref:' . $pref['preference_id'], $idRecarga]);

    $pdo->commit();

    echo json_encode([
        'ok' => true,
        'id_recarga' => $idRecarga,
        'preference_id' => $pref['preference_id'],
        'init_point' => $pref['init_point'],
        'mensaje' => 'Redirigiendo a Mercado Pagoâ€¦',
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode(['ok' => false, 'mensaje' => $e->getMessage() ?: 'Error al iniciar recarga.'], JSON_UNESCAPED_UNICODE);
}
