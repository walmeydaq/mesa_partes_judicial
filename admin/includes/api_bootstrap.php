<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/security_helper.php';
require_once __DIR__ . '/authz_menu.php';

function admin_api_deny(int $code = 403, string $msg = 'Acceso no autorizado'): void
{
    if (!headers_sent()) {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
    }
    echo json_encode(['ok' => false, 'msg' => $msg], JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Bootstrap unificado para endpoints JSON del panel admin.
 *
 * @param array{
 *     auth?: 'admin'|'panel'|'menu'|'roles',
 *     menu_page?: string,
 *     roles?: list<string>,
 *     csrf?: bool,
 *     config?: bool
 * } $opts
 */
function admin_api_bootstrap(array $opts = []): void
{
    security_session_start();

    if (!headers_sent()) {
        header('Content-Type: application/json; charset=utf-8');
    }
    security_send_headers(true);

    $auth = (string) ($opts['auth'] ?? 'admin');
    $csrf = (bool) ($opts['csrf'] ?? true);
    $loadConfig = (bool) ($opts['config'] ?? true);

    if ($loadConfig) {
        require_once __DIR__ . '/../../core/config_load.php';
        if (isset($pdo) && $pdo instanceof PDO) {
            $GLOBALS['pdo'] = $pdo;
        }
        if (isset($webConfig) && is_array($webConfig)) {
            $GLOBALS['webConfig'] = $webConfig;
        }
        if (!isset($GLOBALS['pdo']) || !($GLOBALS['pdo'] instanceof PDO)) {
            admin_api_deny(500, 'Error de conexión a base de datos.');
        }
    }

    if (!isset($_SESSION['usuario']) || !is_array($_SESSION['usuario'])) {
        admin_api_deny(403, 'Acceso no autorizado');
    }

    $usuario = $_SESSION['usuario'];
    $rol = (string) ($usuario['rol'] ?? '');

    switch ($auth) {
        case 'panel':
            if (!usuarioTieneAccesoPanel($usuario)) {
                admin_api_deny(403, 'Acceso no autorizado');
            }
            break;

        case 'menu':
            $menuPage = trim((string) ($opts['menu_page'] ?? ''));
            if ($menuPage === '') {
                admin_api_deny(500, 'Configuración de menú inválida.');
            }
            if (!isMenuPageAllowedForRole($rol, $menuPage)) {
                admin_api_deny(403, 'Acceso no autorizado');
            }
            if ($rol !== 'admin') {
                if (!usuarioTieneAccesoPanel($usuario)) {
                    admin_api_deny(403, 'Acceso no autorizado');
                }
                /** @var PDO $pdo */
                global $pdo;
                $idUsuario = resolveSessionUserId($usuario);
                if (!userCanAccessCurrentPage($pdo, $idUsuario, $rol, $menuPage)) {
                    admin_api_deny(403, 'Acceso no autorizado');
                }
            }
            break;

        case 'roles':
            $allowedRoles = $opts['roles'] ?? [];
            if (!is_array($allowedRoles) || $allowedRoles === [] || !in_array($rol, $allowedRoles, true)) {
                admin_api_deny(403, 'Acceso no autorizado');
            }
            break;

        case 'admin':
        default:
            if ($rol !== 'admin') {
                admin_api_deny(403, 'Acceso no autorizado');
            }
            break;
    }

    if ($csrf) {
        security_csrf_token();
        security_admin_require_csrf_mutation();
    } else {
        security_csrf_token();
    }
}
