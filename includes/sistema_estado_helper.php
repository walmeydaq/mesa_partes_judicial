<?php
declare(strict_types=1);


require_once __DIR__ . '/security_helper.php';
/**
 * Control de acceso público según modo_sistema (producción, mantenimiento, lanzamiento).
 * Los administradores con sesión activa siempre ven el sitio completo.
 */

function sistema_usuario_es_admin_sesion(): bool
{
    security_session_start();
    $usuario = $_SESSION['usuario'] ?? null;
    return is_array($usuario) && (($usuario['rol'] ?? '') === 'admin');
}

function sistema_estado_es_ruta_excluida(): bool
{
    $script = strtolower(str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '')));
    $uri = strtolower((string) ($_SERVER['REQUEST_URI'] ?? ''));

    if (str_contains($uri, '/admin') || str_contains($script, '/admin/')) {
        return true;
    }
    if (str_ends_with($script, '/mantenimiento.php') || str_ends_with($script, '/portada_lanzamiento.php')) {
        return true;
    }
    return false;
}

function sistema_mantenimiento_activo(array $webConfig): bool
{
    return ($webConfig['modo_sistema'] ?? 'produccion') === 'mantenimiento';
}

/**
 * Lanzamiento previo a la fecha configurada. Si ya pasó la fecha, el sitio se muestra normal.
 */
function sistema_lanzamiento_activo(array $webConfig): bool
{
    if (($webConfig['modo_sistema'] ?? 'produccion') !== 'lanzamiento') {
        return false;
    }
    $fechaRaw = trim((string) ($webConfig['fecha_hora_lanzamiento'] ?? ''));
    if ($fechaRaw === '') {
        return true;
    }
    try {
        $dt = new DateTime($fechaRaw, new DateTimeZone('America/Lima'));
    } catch (Exception $e) {
        return true;
    }
    $ahora = new DateTime('now', new DateTimeZone('America/Lima'));
    return $ahora < $dt;
}

function sistema_estado_aplicar_portada_publica(array $webConfig): void
{
    if (defined('SISTEMA_ESTADO_PORTADA_APLICADA')) {
        return;
    }
    if (sistema_estado_es_ruta_excluida()) {
        return;
    }
    if (sistema_usuario_es_admin_sesion()) {
        return;
    }

    $root = dirname(__DIR__);

    if (sistema_mantenimiento_activo($webConfig)) {
        define('SISTEMA_ESTADO_PORTADA_APLICADA', true);
        require $root . '/mantenimiento.php';
        exit;
    }

    if (sistema_lanzamiento_activo($webConfig)) {
        define('SISTEMA_ESTADO_PORTADA_APLICADA', true);
        require $root . '/portada_lanzamiento.php';
        exit;
    }
}
