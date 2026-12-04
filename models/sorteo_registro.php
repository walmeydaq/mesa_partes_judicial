<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/security_helper.php';
security_session_start();
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../includes/sorteo_ticket_helper.php';
require_once __DIR__ . '/../includes/image_upload_helper.php';
require_once __DIR__ . '/../includes/sorteos_media_helper.php';

if (!isset($_SESSION['usuario'])) {
    echo json_encode(['ok' => false, 'msg' => 'Tu sesión ha expirado. Por favor ingresa nuevamente.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['ok' => false, 'msg' => 'Método no permitido']);
    exit;
}

security_require_csrf_post(function (string $msg): void {
    http_response_code(403);
    echo json_encode(['ok' => false, 'msg' => $msg], JSON_UNESCAPED_UNICODE);
    exit;
});

$id_usuario = (int) ($_SESSION['usuario']['id'] ?? $_SESSION['usuario']['id_usuario'] ?? 0);
$id_sorteo = (int) ($_POST['id_sorteo'] ?? 0);
$modalidad = trim((string) ($_POST['modalidad'] ?? ''));
$cantidad = (int) ($_POST['cantidad_tickets'] ?? 1);
$monto = (float) ($_POST['monto_total'] ?? 0);

if ($id_sorteo <= 0) {
    echo json_encode(['ok' => false, 'msg' => 'Error: No se identificó el sorteo.']);
    exit;
}

$sorteo = sorteo_obtener_por_id($pdo, $id_sorteo);
if (!$sorteo || ($sorteo['estado'] ?? '') !== 'activo') {
    echo json_encode(['ok' => false, 'msg' => 'Este sorteo no está disponible.']);
    exit;
}

if ($modalidad === 'gratis') {
    $res = sorteo_registrar_gratis($pdo, $id_usuario, $sorteo);
    echo json_encode($res, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($modalidad === '') {
    echo json_encode(['ok' => false, 'msg' => 'Selecciona una modalidad.']);
    exit;
}

$mods = sorteo_modalidades_activas($sorteo);
if ($modalidad === 'boleta' && !$mods['pedido_tienda']) {
    echo json_encode(['ok' => false, 'msg' => 'La modalidad de recojo en tienda no está habilitada.']);
    exit;
}
if ($modalidad === 'compra' && !$mods['compra_tickets']) {
    echo json_encode(['ok' => false, 'msg' => 'La compra de tickets no está habilitada para este sorteo.']);
    exit;
}

if (!isset($_FILES['imagen_evidencia']) || $_FILES['imagen_evidencia']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['ok' => false, 'msg' => 'Es obligatorio subir la foto del comprobante.']);
    exit;
}

try {
    $resImg = image_upload_procesar(
        $_FILES['imagen_evidencia'],
        sorteos_media_path('evidencias'),
        'evi_' . $id_sorteo . '_',
        1000
    );
    if (!$resImg['ok']) {
        throw new Exception($resImg['msg']);
    }
    $rutaRelativa = $resImg['db_url'];

    $tokenUnico = bin2hex(random_bytes(32));
    $sql = "INSERT INTO sorteo_participaciones
            (id_usuario, id_sorteo, token_unico, modalidad, cantidad_tickets, monto_declarado, url_imagen_evidencia, estado, origen_auto, fecha_registro)
            VALUES (?, ?, ?, ?, ?, ?, ?, 'pendiente', 0, NOW())";
    $pdo->prepare($sql)->execute([
        $id_usuario, $id_sorteo, $tokenUnico, $modalidad, $cantidad, $monto, $rutaRelativa,
    ]);

    echo json_encode([
        'ok' => true,
        'token' => $tokenUnico,
        'requiere_confirmacion' => (int) ($sorteo['requiere_confirmacion_ticket'] ?? 0),
        'msg' => '¡Registro exitoso! Redirigiendo...',
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    security_json_error($e);
}
