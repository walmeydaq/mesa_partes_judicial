<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/security_helper.php';
security_session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /recuperar_clave/');
    exit;
}

require __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../includes/client_ip.php';
require_once __DIR__ . '/../includes/rate_limiter.php';
require_once __DIR__ . '/../includes/usuario_password_reset_helper.php';

$tokenPost = $_POST['csrf_token'] ?? '';
$tokenSession = $_SESSION['csrf_token'] ?? '';

if ($tokenPost === '' || !hash_equals((string) $tokenSession, (string) $tokenPost)) {
    header('Location: /recuperar_clave/?error=security');
    exit;
}

$rl = rate_limit_hit('recuperar_clave', client_ip(), 5, 900);
if ($rl['blocked']) {
    header('Location: /recuperar_clave/?error=ratelimit');
    exit;
}

$captchaUser = strtoupper(trim((string) ($_POST['captcha'] ?? '')));
$captchaReal = strtoupper((string) ($_SESSION['captcha_code'] ?? ''));
if ($captchaReal === '' || $captchaUser === '' || $captchaUser !== $captchaReal) {
    unset($_SESSION['captcha_code']);
    header('Location: /recuperar_clave/?error=captcha');
    exit;
}
unset($_SESSION['captcha_code']);

$email = strtolower(trim((string) ($_POST['email'] ?? '')));
if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header('Location: /recuperar_clave/?error=email');
    exit;
}

if (!isset($webConfig) || !is_array($webConfig)) {
    try {
        $stCfg = $pdo->query('SELECT * FROM configuracion LIMIT 1');
        $webConfig = $stCfg ? ($stCfg->fetch(PDO::FETCH_ASSOC) ?: []) : [];
    } catch (Throwable $e) {
        $webConfig = [];
    }
}

if (!usuario_password_reset_smtp_disponible($webConfig)) {
    header('Location: /recuperar_clave/?error=mail');
    exit;
}

try {
    $resultado = usuario_password_reset_enviar($pdo, $email, $webConfig, true);
    if (!$resultado['ok']) {
        header('Location: /recuperar_clave/?error=mail');
        exit;
    }

    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    header('Location: /recuperar_clave/?sent=1');
    exit;
} catch (Throwable $e) {
    error_log('recuperar_clave_model: ' . $e->getMessage());
    header('Location: /recuperar_clave/?error=3');
    exit;
}
