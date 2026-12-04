<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/security_helper.php';
security_session_start();
security_send_headers(false);
header('Content-Type: application/json; charset=utf-8');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'msg' => 'Método no permitido'], JSON_UNESCAPED_UNICODE);
    exit;
}

security_require_csrf_post(function (string $msg): void {
    http_response_code(403);
    echo json_encode(['ok' => false, 'msg' => $msg], JSON_UNESCAPED_UNICODE);
    exit;
});

require __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../includes/guia_turistica_helper.php';
require_once __DIR__ . '/../includes/directorio_publicacion_helper.php';
require_once __DIR__ . '/../includes/guia_asociacion_email_helper.php';

$idUsuario = directorio_publicacion_usuario_id();
if ($idUsuario <= 0) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'msg' => 'Debes iniciar sesión para solicitar el código.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$idPunto = isset($_POST['id_punto']) ? (int) $_POST['id_punto'] : 0;
$email = strtolower(trim((string) ($_POST['email'] ?? '')));

if ($idPunto <= 0) {
    echo json_encode(['ok' => false, 'msg' => 'Punto turístico no válido.'], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email, 'UTF-8') > 255) {
    echo json_encode(['ok' => false, 'msg' => 'Ingresa un correo electrónico válido.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$cooldownRestante = guia_solicitar_codigo_cooldown_restante($idPunto);
if ($cooldownRestante > 0) {
    http_response_code(429);
    echo json_encode([
        'ok' => false,
        'msg' => guia_solicitar_codigo_cooldown_mensaje($cooldownRestante),
        'retry_after' => $cooldownRestante,
        'cooldown_seconds' => guia_solicitar_codigo_cooldown_segundos(),
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!security_rate_limit('guia_solicitar_codigo', 5, 600)) {
    http_response_code(429);
    echo json_encode([
        'ok' => false,
        'msg' => 'Demasiadas solicitudes. Espera unos minutos e inténtalo de nuevo.',
        'retry_after' => 600,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $stPunto = $pdo->prepare(
        "SELECT id_punto, nombre, slug, id_usuario, estado
         FROM guia_punto
         WHERE id_punto = ? AND estado = 'activo'
         LIMIT 1"
    );
    $stPunto->execute([$idPunto]);
    $punto = $stPunto->fetch(PDO::FETCH_ASSOC);
    if (!$punto) {
        echo json_encode(['ok' => false, 'msg' => 'El punto turístico no está disponible.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ((int) ($punto['id_usuario'] ?? 0) > 0) {
        echo json_encode(['ok' => false, 'msg' => 'Este punto ya tiene un gestor asociado.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $stUser = $pdo->prepare(
        'SELECT id_usuario, nombres, apellidos, email, telefono, whatsapp, estado
         FROM usuario
         WHERE id_usuario = ?
         LIMIT 1'
    );
    $stUser->execute([$idUsuario]);
    $usuario = $stUser->fetch(PDO::FETCH_ASSOC);
    if (!$usuario || (string) ($usuario['estado'] ?? '') !== 'activo') {
        http_response_code(403);
        echo json_encode(['ok' => false, 'msg' => 'Tu cuenta no está habilitada para esta solicitud.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    global $webConfig;
    $envio = guia_email_enviar_solicitud_codigo(
        $pdo,
        $usuario,
        $punto,
        $email,
        is_array($webConfig ?? null) ? $webConfig : null
    );

    if (!empty($envio['ok'])) {
        guia_solicitar_codigo_cooldown_registrar($idPunto);
        $cooldown = guia_solicitar_codigo_cooldown_segundos();
        echo json_encode([
            'ok' => true,
            'msg' => (string) ($envio['msg'] ?? 'Solicitud enviada correctamente.'),
            'retry_after' => $cooldown,
            'cooldown_seconds' => $cooldown,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    echo json_encode([
        'ok' => false,
        'msg' => (string) ($envio['msg'] ?? 'No se pudo enviar la solicitud.'),
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    security_json_error($e, 500, 'Error al enviar la solicitud');
}
