<?php
    declare(strict_types=1);
    
require_once __DIR__ . '/../includes/security_helper.php';
security_session_start();
    require_once __DIR__ . '/../core/config_load.php';
    require_once __DIR__ . '/includes/authz_menu.php';
    require_once __DIR__ . '/includes/panel_auth.php';

    // Generar token CSRF si no existe
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    if (isset($_SESSION['usuario']) && usuarioTieneAccesoPanel($_SESSION['usuario'])) {
        try {
            $idUsuario = resolveSessionUserId($_SESSION['usuario']);
            if ($idUsuario > 0 && empty($_SESSION['usuario']['id_usuario'])) {
                $_SESSION['usuario']['id_usuario'] = $idUsuario;
            }
            $rolUsuario = (string)($_SESSION['usuario']['rol'] ?? '');
            $urlDestino = getFirstAllowedMenuUrl($pdo, $idUsuario, $rolUsuario);
            header("Location: " . $urlDestino);
            exit;
        } catch (Exception $e) {
            $rolUsuario = (string) ($_SESSION['usuario']['rol'] ?? '');
            header('Location: ' . panelDefaultEntryUrl($rolUsuario));
            exit;
        }
    }

    $intentos = (int) ($_SESSION['admin_login_attempts'] ?? 0);
    $showAdminCaptcha = security_login_requires_captcha('login_admin_fail', $intentos, 3);
    include 'includes/head_setup.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Acceso administración — SISMYPE</title>
    <link rel="stylesheet" href="<?php echo autoVer('styles/admin.css'); ?>">
</head>
<body class="admin-login-page">
    <div class="admin-login-wrapper">
        <div class="admin-login-decor" aria-hidden="true"></div>
        <div class="admin-login-card" role="main">
            <header class="admin-login-card__header">
                <div class="admin-login-card__brand" aria-hidden="true">
                    <svg class="admin-login-card__logo" viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg" focusable="false">
                        <rect width="40" height="40" rx="10" fill="url(#admin-login-grad)"/>
                        <path d="M12 22l6-10 6 10H12z" fill="#fff" fill-opacity=".95"/>
                        <defs>
                            <linearGradient id="admin-login-grad" x1="0" y1="0" x2="40" y2="40" gradientUnits="userSpaceOnUse">
                                <stop stop-color="#2563eb"/>
                                <stop offset="1" stop-color="#1d4ed8"/>
                            </linearGradient>
                        </defs>
                    </svg>
                </div>
                <h1 class="admin-login-card__title">Panel de administración</h1>
                <p class="admin-login-card__subtitle">Ingresa tu correo y contraseña para continuar.</p>
            </header>

            <div id="admin-login-message" class="admin-login-message" role="alert"></div>

            <form id="form-login" class="admin-login-form" autocomplete="off" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

                <div class="admin-login-field">
                    <label for="email">Correo electrónico</label>
                    <input type="email" name="email" id="email" required placeholder="nombre@empresa.com" inputmode="email">
                </div>

                <div class="admin-login-field">
                    <label for="password">Contraseña</label>
                    <div class="admin-login-password-wrap">
                        <input type="password" name="password" id="password" required placeholder="Ingresa tu contraseña" autocomplete="current-password">
                        <button type="button" id="toggle-password" class="admin-login-pw-toggle" aria-label="Mostrar contraseña" aria-pressed="false">Mostrar</button>
                    </div>
                </div>

                <div id="captcha-container" class="admin-login-captcha<?= $showAdminCaptcha ? ' is-visible' : '' ?>">
                    <label for="captcha">Código de seguridad</label>
                    <div class="admin-login-captcha__row">
                        <img src="../includes/captcha.php" alt="Código de verificación" id="captcha-img" width="120" height="40" loading="lazy">
                        <button type="button" id="btn-refresh-captcha" class="admin-login-captcha__refresh" title="Generar otro código" aria-label="Generar otro código">&#x21bb;</button>
                        <input type="text" id="captcha" name="captcha" placeholder="Código" autocomplete="off" maxlength="12" spellcheck="false"<?= $showAdminCaptcha ? ' required' : '' ?>>
                    </div>
                </div>

                <button type="submit" id="btn-login" class="btn primary admin-login-submit">Entrar al panel</button>
            </form>
        </div>
    </div>
    <script src="<?= autoVer('js/login.js') ?>" defer></script>
</body>
</html>
