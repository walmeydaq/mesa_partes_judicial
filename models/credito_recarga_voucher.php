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

if (!security_rate_limit('credito_recarga_voucher', 10, 60)) {
    http_response_code(429);
    echo json_encode(['ok' => false, 'mensaje' => 'Demasiadas solicitudes.'], JSON_UNESCAPED_UNICODE);
    exit;
}

require __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../includes/image_upload_helper.php';
require_once __DIR__ . '/../includes/credito_helper.php';

$idUsuario = credito_usuario_id_sesion();
$monto = credito_redondear((float) ($_POST['monto'] ?? 0));
$metodo = (string) ($_POST['metodo'] ?? 'yape');
$referencia = trim((string) ($_POST['referencia'] ?? ''));

if ($monto < CREDITO_RECARGA_MIN || $monto > CREDITO_RECARGA_MAX) {
    echo json_encode(['ok' => false, 'mensaje' => 'Monto entre S/ ' . CREDITO_RECARGA_MIN . ' y S/ ' . CREDITO_RECARGA_MAX . '.'], JSON_UNESCAPED_UNICODE);
    exit;
}
if (!in_array($metodo, ['yape', 'plin'], true)) {
    echo json_encode(['ok' => false, 'mensaje' => 'Método no válido.'], JSON_UNESCAPED_UNICODE);
    exit;
}
if (empty($_FILES['voucher'])) {
    echo json_encode(['ok' => false, 'mensaje' => 'Debes adjuntar la captura del voucher.'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $pdo->beginTransaction();
    $stmtIns = $pdo->prepare(
        "INSERT INTO credito_recarga (id_usuario, monto, pago_metodo, pago_estado) VALUES (?, ?, ?, 'pendiente')"
    );
    $stmtIns->execute([$idUsuario, $monto, $metodo]);
    $idRecarga = (int) $pdo->lastInsertId();

    $up = image_upload_procesar($_FILES['voucher'], 'img/vouchers', 'cred_' . $idRecarga . '_', 1200, 5 * 1024 * 1024);
    if (!$up['ok']) {
        throw new RuntimeException($up['msg']);
    }

    $pdo->prepare(
        "UPDATE credito_recarga SET pago_estado='en_revision', pago_referencia=?, voucher_url=? WHERE id_recarga=?"
    )->execute([$referencia !== '' ? $referencia : null, (string) ($up['db_url'] ?? ''), $idRecarga]);

    $pdo->commit();
    echo json_encode([
        'ok' => true,
        'mensaje' => 'Voucher enviado. Tu monedero se abonará tras la revisión del administrador.',
        'id_recarga' => $idRecarga,
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode(['ok' => false, 'mensaje' => $e->getMessage() ?: 'Error al enviar voucher.'], JSON_UNESCAPED_UNICODE);
}
