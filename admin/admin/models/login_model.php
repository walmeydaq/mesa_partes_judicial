<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/security_helper.php';
header('Content-Type: application/json; charset=utf-8');

security_session_start();

require __DIR__ . '/../../core/db.php';
require_once __DIR__ . '/../../includes/client_ip.php';
require_once __DIR__ . '/../includes/authz_menu.php';
require_once __DIR__ . '/../includes/panel_auth.php';

/**
 * @param array{ok?:bool,msg:string,show_captcha?:bool,attempts?:int,redirect?:string} $payload
 */
$adminLoginJson = static function (array $payload, int $http = 200): void {
    http_response_code($http);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
};

$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($method !== 'POST') {
        throw new Exception('Método no permitido');
    }

    if (!security_rate_limit_ip('login_admin', 25, 900)) {
        throw new Exception('Demasiados intentos. Espera unos minutos e inténtalo de nuevo.');
    }

    $tokenPost = $_POST['csrf_token'] ?? '';
    $tokenSession = $_SESSION['csrf_token'] ?? '';

    if (empty($tokenPost) || empty($tokenSession) || !hash_equals($tokenSession, $tokenPost)) {
        throw new Exception('Alerta de seguridad: La sesión ha expirado.');
    }
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    $intentos = (int) ($_SESSION['admin_login_attempts'] ?? 0);
    $requiresCaptcha = security_login_requires_captcha('login_admin_fail', $intentos, 3);

    if ($requiresCaptcha) {
        $captchaInput = strtoupper(trim((string) ($_POST['captcha'] ?? '')));
        $captchaReal = strtoupper((string) ($_SESSION['captcha_code'] ?? ''));

        if ($captchaReal === '' || $captchaInput === '' || $captchaInput !== $captchaReal) {
            $intentos++;
            $_SESSION['admin_login_attempts'] = $intentos;
            $fails = security_login_fail_record('login_admin_fail');
            require_once __DIR__ . '/../../includes/ip_ban_helper.php';
            ip_ban_auto_maybe_from_login_fail(client_ip(), $fails);
            unset($_SESSION['captcha_code']);
            $adminLoginJson([
                'ok' => false,
                'msg' => 'Código de seguridad incorrecto.',
                'show_captcha' => true,
                'attempts' => $intentos,
            ], 400);
        }
    }

    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        throw new Exception('Ingrese email y contraseña.');
    }

    $sql = "SELECT id_usuario, nombres, apellidos, email, hash_password, rol, estado
            FROM usuario
            WHERE email = :email AND rol IN ('admin', 'asociado', 'repartidor', 'reportero') LIMIT 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || !password_verify($password, $user['hash_password'])) {
        $intentos++;
        $_SESSION['admin_login_attempts'] = $intentos;
        $fails = security_login_fail_record('login_admin_fail');
        require_once __DIR__ . '/../../includes/ip_ban_helper.php';
        ip_ban_auto_maybe_from_login_fail(client_ip(), $fails);
        $showCaptcha = security_login_requires_captcha('login_admin_fail', $intentos, 3);
        $msg = 'Credenciales inválidas.';
        if ($showCaptcha) {
            $msg .= ' Debe ingresar el código captcha.';
        }
        $adminLoginJson([
            'ok' => false,
            'msg' => $msg,
            'show_captcha' => $showCaptcha,
            'attempts' => $intentos,
        ], 401);
    }

    if ($user['estado'] !== 'activo') {
        throw new Exception('Cuenta inactiva.');
    }

    unset($_SESSION['admin_login_attempts'], $_SESSION['login_attempts'], $_SESSION['captcha_code']);
    security_login_fail_reset('login_admin_fail');
    security_regenerate_session_on_login();

    $uip = client_ip();
    $updateSql = 'UPDATE usuario SET fecha_ult_acceso = NOW(), ultima_ip = :ip WHERE id_usuario = :id';
    $stmtUpdate = $pdo->prepare($updateSql);
    $stmtUpdate->execute([':ip' => $uip, ':id' => $user['id_usuario']]);

    $_SESSION['usuario'] = [
        'id'         => (int) $user['id_usuario'],
        'id_usuario' => (int) $user['id_usuario'],
        'nombres'    => $user['nombres'],
        'apellidos'  => $user['apellidos'],
        'email'      => $user['email'],
        'rol'        => $user['rol'],
    ];

    assignPrincipalEstablecimientoIfEmpty($pdo, (int) $user['id_usuario']);

    $stmtEst = $pdo->prepare('SELECT id_establecimiento FROM usuario_establecimientos WHERE id_usuario = ? ORDER BY es_principal DESC LIMIT 1');
    $stmtEst->execute([$user['id_usuario']]);
    $_SESSION['id_establecimiento'] = $stmtEst->fetchColumn() ?: 0;

    $urlDestino = getFirstAllowedMenuUrl($pdo, (int) $user['id_usuario'], (string) $user['rol']);

    echo json_encode(['ok' => true, 'msg' => 'Acceso Autorizado.', 'redirect' => $urlDestino], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    security_json_error($e);
}
