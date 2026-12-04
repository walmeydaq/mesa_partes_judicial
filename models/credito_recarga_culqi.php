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

if (!security_rate_limit('credito_recarga_culqi', 10, 60)) {
    http_response_code(429);
    echo json_encode(['ok' => false, 'mensaje' => 'Demasiadas solicitudes.'], JSON_UNESCAPED_UNICODE);
    exit;
}

require __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../includes/culqi_helper.php';
require_once __DIR__ . '/../includes/credito_helper.php';

$idUsuario = credito_usuario_id_sesion();
$monto = credito_redondear((float) ($_POST['monto'] ?? 0));
$token = trim((string) ($_POST['token_culqi'] ?? ''));
$email = trim((string) ($_POST['email'] ?? ($_SESSION['usuario']['email'] ?? '')));

if ($monto < CREDITO_RECARGA_MIN || $monto > CREDITO_RECARGA_MAX) {
    echo json_encode(['ok' => false, 'mensaje' => 'Monto entre S/ ' . CREDITO_RECARGA_MIN . ' y S/ ' . CREDITO_RECARGA_MAX . '.'], JSON_UNESCAPED_UNICODE);
    exit;
}
if ($token === '') {
    echo json_encode(['ok' => false, 'mensaje' => 'Faltan datos del pago.'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $pdo->beginTransaction();

    $stmtIns = $pdo->prepare(
        "INSERT INTO credito_recarga (id_usuario, monto, pago_metodo, pago_estado) VALUES (?, ?, 'culqi', 'pendiente')"
    );
    $stmtIns->execute([$idUsuario, $monto]);
    $idRecarga = (int) $pdo->lastInsertId();

    $centimos = (int) round($monto * 100);
    $resp = culqi_crear_cargo($token, $centimos, $email !== '' ? $email : 'cliente@delivery.local', [
        'id_recarga' => (string) $idRecarga,
        'descripcion' => 'Recarga monedero #' . $idRecarga,
    ]);

    if (!$resp['ok']) {
        $pdo->prepare("UPDATE credito_recarga SET pago_estado='rechazado', motivo_rechazo=? WHERE id_recarga=?")
            ->execute([mb_substr($resp['msg'], 0, 255), $idRecarga]);
        $pdo->commit();
        echo json_encode(['ok' => false, 'mensaje' => 'Pago rechazado: ' . $resp['msg']], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $chargeId = (string) ($resp['charge']['id'] ?? '');
    $pdo->prepare(
        "UPDATE credito_recarga SET culqi_token=NULL, culqi_charge_id=?, pago_referencia=? WHERE id_recarga=?"
    )->execute([$chargeId, $chargeId, $idRecarga]);

    $ap = credito_aprobar_recarga($pdo, $idRecarga, 0);
    if (!$ap['ok']) {
        throw new RuntimeException($ap['mensaje']);
    }

    $pdo->commit();
    echo json_encode([
        'ok' => true,
        'mensaje' => 'Recarga abonada al monedero correctamente.',
        'saldo' => $ap['saldo'] ?? credito_obtener_saldo($pdo, $idUsuario),
        'id_recarga' => $idRecarga,
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode(['ok' => false, 'mensaje' => $e->getMessage() ?: 'Error al procesar recarga.'], JSON_UNESCAPED_UNICODE);
}
