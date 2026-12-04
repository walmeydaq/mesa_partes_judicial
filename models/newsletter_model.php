<?php
declare(strict_types=1);

/**
 * API pública newsletter: suscribir.
 */

require_once __DIR__ . '/../includes/security_helper.php';
security_session_start();
security_send_headers(false);
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../core/config_load.php';
require_once __DIR__ . '/../includes/newsletter_helper.php';

$method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
$action = (string) ($_POST['action'] ?? $_GET['action'] ?? '');

if ($method !== 'POST' || $action !== 'suscribir') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'msg' => 'Método no permitido'], JSON_UNESCAPED_UNICODE);
    exit;
}

security_require_csrf_post(static function (string $msg): void {
    http_response_code(403);
    echo json_encode(['ok' => false, 'msg' => $msg], JSON_UNESCAPED_UNICODE);
    exit;
});

if (!security_rate_limit_ip('newsletter_suscribir', 6, 900)) {
    http_response_code(429);
    echo json_encode([
        'ok' => false,
        'msg' => 'Demasiados intentos. Espera unos minutos e inténtalo de nuevo.',
        'retry_after' => 300,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!security_rate_limit('newsletter_suscribir_session', 6, 900)) {
    http_response_code(429);
    echo json_encode([
        'ok' => false,
        'msg' => 'Demasiados intentos. Espera unos minutos e inténtalo de nuevo.',
        'retry_after' => 300,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$email = (string) ($_POST['email'] ?? '');
$consent = isset($_POST['consentimiento']) && (string) $_POST['consentimiento'] === '1';

$res = newsletter_suscribir($pdo, $email, $consent, $webConfig ?? null);
if (!empty($res['retry_after'])) {
    header('Retry-After: ' . (int) $res['retry_after']);
}
echo json_encode($res, JSON_UNESCAPED_UNICODE);
