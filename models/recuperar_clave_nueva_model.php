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

$token = trim((string) ($_POST['token'] ?? ''));
$tokenQs = rawurlencode($token);

if ($tokenPost === '' || !hash_equals((string) $tokenSession, (string) $tokenPost)) {
    header('Location: /recuperar_clave/nueva/?token=' . $tokenQs . '&error=security');
    exit;
}

$rl = rate_limit_hit('recuperar_clave_nueva', client_ip(), 8, 900);
if ($rl['blocked']) {
    header('Location: /recuperar_clave/nueva/?token=' . $tokenQs . '&error=ratelimit');
    exit;
}

$pass1 = (string) ($_POST['new_password'] ?? '');
$pass2 = (string) ($_POST['new_password2'] ?? '');

if ($pass1 === '' || $pass2 === '') {
    header('Location: /recuperar_clave/nueva/?token=' . $tokenQs . '&error=3');
    exit;
}

if ($pass1 !== $pass2) {
    header('Location: /recuperar_clave/nueva/?token=' . $tokenQs . '&error=2');
    exit;
}

if (strlen($pass1) < 8 || !preg_match('/[A-Za-z]/', $pass1) || !preg_match('/\d/', $pass1)) {
    header('Location: /recuperar_clave/nueva/?token=' . $tokenQs . '&error=weak');
    exit;
}

try {
    $resultado = usuario_password_reset_aplicar($pdo, $token, $pass1);
    if (!$resultado['ok']) {
        $code = str_contains((string) ($resultado['msg'] ?? ''), 'caducado') ? 'expired' : 'invalid';
        header('Location: /recuperar_clave/nueva/?error=' . $code);
        exit;
    }

    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    rate_limit_reset('recuperar_clave_nueva', client_ip());
    header('Location: /login/?success=2');
    exit;
} catch (Throwable $e) {
    error_log('recuperar_clave_nueva_model: ' . $e->getMessage());
    header('Location: /recuperar_clave/nueva/?token=' . $tokenQs . '&error=3');
    exit;
}
