<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/security_helper.php';
header('Content-Type: application/json; charset=utf-8');
security_session_start();
security_send_headers(true);

require_once __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../includes/libro_reclamaciones_helper.php';

try {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        throw new RuntimeException('Método no permitido');
    }

    if (!security_rate_limit_ip('libro_reclamaciones', 8, 900)) {
        http_response_code(429);
        echo json_encode([
            'ok' => false,
            'msg' => 'Demasiados envíos desde esta dirección. Espera unos minutos e inténtalo de nuevo.',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if (!security_csrf_validate()) {
        throw new RuntimeException('Error de seguridad: la sesión expiró. Recarga la página.');
    }

    $captcha = strtoupper(trim((string) ($_POST['captcha'] ?? '')));
    if (!isset($_SESSION['captcha_code']) || $captcha === '' || $captcha !== (string) $_SESSION['captcha_code']) {
        throw new RuntimeException('El código de seguridad (captcha) es incorrecto.');
    }

    $valid = libro_reclamaciones_validar_entrada($_POST);
    if (empty($valid['ok'])) {
        throw new RuntimeException((string) ($valid['msg'] ?? 'Datos incompletos.'));
    }

    $result = libro_reclamaciones_registrar($pdo, $valid['data']);
    if (empty($result['ok'])) {
        throw new RuntimeException((string) ($result['msg'] ?? 'No se pudo registrar.'));
    }

    unset($_SESSION['captcha_code']);
    $newCsrf = security_csrf_rotate();

    echo json_encode([
        'ok' => true,
        'msg' => $result['msg'],
        'codigo' => $result['codigo'],
        'hoja_url' => $result['hoja_url'],
        'csrf_token' => $newCsrf,
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    echo json_encode(['ok' => false, 'msg' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
