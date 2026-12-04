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

if (!security_rate_limit('guia_asociar_codigo', 10, 300)) {
    http_response_code(429);
    echo json_encode(['ok' => false, 'msg' => 'Demasiados intentos. Espera unos minutos e inténtalo de nuevo.'], JSON_UNESCAPED_UNICODE);
    exit;
}

require __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../includes/guia_turistica_helper.php';
require_once __DIR__ . '/../includes/directorio_publicacion_helper.php';
require_once __DIR__ . '/../includes/guia_asociacion_email_helper.php';
require_once __DIR__ . '/../includes/url_helper.php';

$idUsuario = directorio_publicacion_usuario_id();
if ($idUsuario <= 0) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'msg' => 'Debes iniciar sesión para asociar el perfil.'], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!isset($_SESSION['guia_asociar_attempts'])) {
    $_SESSION['guia_asociar_attempts'] = 0;
}

$sessionAttempts = (int) ($_SESSION['guia_asociar_attempts'] ?? 0);
$requiresCaptcha = security_login_requires_captcha('guia_asociar_fail', $sessionAttempts, 3);

$recordFail = static function (): array {
    $attempts = (int) ($_SESSION['guia_asociar_attempts'] ?? 0) + 1;
    $_SESSION['guia_asociar_attempts'] = $attempts;
    security_login_fail_record('guia_asociar_fail');
    unset($_SESSION['captcha_code']);
    $needCaptcha = security_login_requires_captcha('guia_asociar_fail', $attempts, 3);
    return ['attempts' => $attempts, 'need_captcha' => $needCaptcha];
};

if ($requiresCaptcha) {
    $captchaReal = strtoupper((string) ($_SESSION['captcha_code'] ?? ''));
    $captchaUser = strtoupper(trim((string) ($_POST['captcha'] ?? '')));
    if ($captchaReal === '' || $captchaUser === '' || !hash_equals($captchaReal, $captchaUser)) {
        $fail = $recordFail();
        echo json_encode([
            'ok' => false,
            'msg' => 'El código de seguridad (captcha) es incorrecto.',
            'need_captcha' => true,
            'attempts' => (int) $fail['attempts'],
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

$idPunto = isset($_POST['id_punto']) ? (int) $_POST['id_punto'] : 0;
$codigo = (string) ($_POST['codigo'] ?? '');

try {
    $resultado = guia_punto_asociar_usuario_por_codigo($pdo, $idPunto, $idUsuario, $codigo);
    if (empty($resultado['ok'])) {
        $fail = $recordFail();
        echo json_encode([
            'ok' => false,
            'msg' => (string) ($resultado['msg'] ?? 'No se pudo asociar el perfil.'),
            'need_captcha' => (bool) $fail['need_captcha'],
            'attempts' => (int) $fail['attempts'],
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $_SESSION['guia_asociar_attempts'] = 0;
    unset($_SESSION['captcha_code']);
    security_login_fail_reset('guia_asociar_fail');

    if (!empty($resultado['asociado_nuevo']) && !empty($resultado['usuario'])) {
        global $webConfig;
        guia_email_enviar_asociacion(
            $pdo,
            (array) $resultado['usuario'],
            [
                'nombre' => (string) ($resultado['nombre'] ?? ''),
                'slug' => (string) ($resultado['slug'] ?? ''),
            ],
            is_array($webConfig ?? null) ? $webConfig : null
        );
    }

    echo json_encode([
        'ok' => true,
        'msg' => (string) ($resultado['msg'] ?? 'Perfil asociado correctamente.'),
        'redirect' => site_url_cuenta('mi_guia'),
        'need_captcha' => false,
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    security_json_error($e, 500, 'Error al asociar el perfil');
}
