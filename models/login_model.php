<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/security_helper.php';

security_session_start();

if (!isset($_SESSION['login_attempts'])) {
    $_SESSION['login_attempts'] = 0;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../login');
    exit;
}

if (!security_rate_limit_ip('login_public', 25, 900)) {
    header('Location: ../login?error=rate');
    exit;
}

require __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../includes/client_ip.php';
require_once __DIR__ . '/../includes/usuario_perfil_helper.php';

$tokenPost = $_POST['csrf_token'] ?? '';
$tokenSession = $_SESSION['csrf_token'] ?? '';

if (empty($tokenPost) || empty($tokenSession) || !hash_equals($tokenSession, $tokenPost)) {
    header('Location: ../login?error=security');
    exit;
}
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));

$email = trim($_POST['email'] ?? '');
$clave = $_POST['clave'] ?? '';
$remember = isset($_POST['remember']);
$captcha_input = $_POST['captcha'] ?? '';

$sessionAttempts = (int) ($_SESSION['login_attempts'] ?? 0);
$requiresCaptcha = security_login_requires_captcha('login_public_fail', $sessionAttempts, 3);

if ($requiresCaptcha) {
    $captchaReal = strtoupper((string) ($_SESSION['captcha_code'] ?? ''));
    $captchaUser = strtoupper(trim((string) $captcha_input));
    if ($captchaReal === '' || $captchaUser === '' || $captchaUser !== $captchaReal) {
        $_SESSION['login_attempts'] = $sessionAttempts + 1;
        $fails = security_login_fail_record('login_public_fail');
        require_once __DIR__ . '/../includes/ip_ban_helper.php';
        ip_ban_auto_maybe_from_login_fail(client_ip(), $fails);
        unset($_SESSION['captcha_code']);
        header('Location: ../login?error=3');
        exit;
    }
}

if ($email === '' || $clave === '') {
    header('Location: ../login?error=2');
    exit;
}

try {
    $sql = "SELECT id_usuario, nombres, apellidos, email, hash_password, rol, url_imagen, estado,
                   id_sexo, fecha_nacimiento, naciste_chincha, vives_chincha, id_distrito
            FROM usuario
            WHERE email = :email
            LIMIT 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || !password_verify($clave, $user['hash_password'])) {
        $_SESSION['login_attempts'] = $sessionAttempts + 1;
        $fails = security_login_fail_record('login_public_fail');
        require_once __DIR__ . '/../includes/ip_ban_helper.php';
        ip_ban_auto_maybe_from_login_fail(client_ip(), $fails);
        header('Location: ../login?error=1');
        exit;
    }

    if (($user['estado'] ?? '') !== 'activo') {
        $_SESSION['login_attempts'] = $sessionAttempts + 1;
        $fails = security_login_fail_record('login_public_fail');
        require_once __DIR__ . '/../includes/ip_ban_helper.php';
        ip_ban_auto_maybe_from_login_fail(client_ip(), $fails);
        header('Location: ../login?error=1');
        exit;
    }

    $_SESSION['login_attempts'] = 0;
    unset($_SESSION['captcha_code']);
    security_login_fail_reset('login_public_fail');
    security_regenerate_session_on_login();

    $perfilOk = usuario_perfil_registro_completo_desde_fila($user);
    $_SESSION['usuario'] = [
        'id'         => (int) $user['id_usuario'],
        'nombres'    => $user['nombres'],
        'apellidos'  => $user['apellidos'],
        'email'      => $user['email'],
        'rol'        => $user['rol'],
        'url_imagen' => $user['url_imagen'],
        'perfil_registro_ok' => $perfilOk,
    ];

    $ip_acceso = client_ip();
    $stmtUpdate = $pdo->prepare('UPDATE usuario SET fecha_ult_acceso = NOW(), ultima_ip = :ip WHERE id_usuario = :id');
    $stmtUpdate->execute([':ip' => $ip_acceso, ':id' => $user['id_usuario']]);

    if ($remember) {
        setcookie('remember_email', $email, [
            'expires' => time() + (86400 * 30),
            'path' => '/',
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    } elseif (isset($_COOKIE['remember_email'])) {
        setcookie('remember_email', '', [
            'expires' => time() - 3600,
            'path' => '/',
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    $redir = isset($_POST['redir']) ? trim($_POST['redir']) : '';
    $safeRedir = '';
    if ($redir !== '') {
        $parts = parse_url($redir);
        $isInternal = !isset($parts['scheme']) && !isset($parts['host']) && !str_starts_with($redir, '//');
        if ($isInternal) {
            $safeRedir = ltrim($redir, '/');
        }
    }

    if (!$perfilOk) {
        unset($_SESSION['post_login_redir']);
        if ($safeRedir !== '') {
            $_SESSION['post_login_redir'] = '/' . $safeRedir;
        } else {
            require_once __DIR__ . '/../includes/url_helper.php';
            $_SESSION['post_login_redir'] = site_url_cuenta();
        }
        header('Location: ' . usuario_perfil_ruta_completar_registro());
        exit;
    }

    if ($safeRedir !== '') {
        header('Location: /' . $safeRedir);
    } else {
        require_once __DIR__ . '/../includes/url_helper.php';
        header('Location: ' . site_url_cuenta());
    }
    exit;
} catch (Throwable $e) {
    header('Location: ../login?error=1');
    exit;
}
