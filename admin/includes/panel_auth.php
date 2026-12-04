<?php
declare(strict_types=1);

/** Roles con acceso al panel /admin/ */
const PANEL_ACCESS_ROLES = ['admin', 'asociado', 'repartidor', 'reportero'];

function usuarioTieneAccesoPanel(?array $usuario): bool
{
    if (!$usuario) {
        return false;
    }
    $rol = (string) ($usuario['rol'] ?? '');
    return in_array($rol, PANEL_ACCESS_ROLES, true);
}

function rolTieneAccesoPanel(string $rol): bool
{
    return in_array($rol, PANEL_ACCESS_ROLES, true);
}

/**
 * Asigna el establecimiento principal si el usuario no tiene ninguno.
 */
function assignPrincipalEstablecimientoIfEmpty(PDO $pdo, int $userId): void
{
    if ($userId <= 0) {
        return;
    }

    $stmtCheck = $pdo->prepare('SELECT COUNT(*) FROM usuario_establecimientos WHERE id_usuario = :id');
    $stmtCheck->execute([':id' => $userId]);
    if ((int) $stmtCheck->fetchColumn() > 0) {
        return;
    }

    $stmtMainEst = $pdo->query(
        'SELECT id_establecimiento FROM establecimientos WHERE estado = 1 ORDER BY es_principal DESC, id_establecimiento ASC LIMIT 1'
    );
    $mainId = $stmtMainEst->fetchColumn();
    if (!$mainId) {
        return;
    }

    $stmtIns = $pdo->prepare(
        'INSERT INTO usuario_establecimientos (id_usuario, id_establecimiento, es_principal) VALUES (:u, :e, 1)'
    );
    $stmtIns->execute([':u' => $userId, ':e' => (int) $mainId]);
}

/**
 * ID del giro de negocio configurado en configuracion (fila id=1).
 */
function getConfiguracionIdGiro(PDO $pdo): ?int
{
    static $cached = null;
    if ($cached !== null) {
        return $cached > 0 ? $cached : null;
    }
    $stmt = $pdo->query('SELECT id_giro FROM configuracion WHERE id = 1 LIMIT 1');
    $val = $stmt->fetchColumn();
    $cached = ($val !== false && $val !== null) ? (int) $val : 0;
    return $cached > 0 ? $cached : null;
}

function getConfiguracionGiroNombre(PDO $pdo): string
{
    $idGiro = getConfiguracionIdGiro($pdo);
    if ($idGiro === null) {
        return '';
    }
    $stmt = $pdo->prepare('SELECT nombre FROM giros WHERE id_giro = ? LIMIT 1');
    $stmt->execute([$idGiro]);
    return (string) ($stmt->fetchColumn() ?: '');
}

/** Páginas por defecto del menú admin según rol (deliverychincha). */
function panelDefaultMenuPages(string $rol): array
{
    return match ($rol) {
        'asociado' => ['pedidos_asociados', 'productos_asociados', 'asociados_horarios', 'caja'],
        'repartidor' => ['pedidos_repartidor', 'pedidos_asociados', 'repartidores_horarios', 'caja'],
        'reportero' => ['publicaciones_dir'],
        default => [],
    };
}

/** URL de entrada al panel si no hay menú asignado. */
function panelDefaultEntryUrl(string $rol): string
{
    require_once __DIR__ . '/../../includes/url_helper.php';
    return match ($rol) {
        'asociado' => site_url_admin_module('pedidos_asociados'),
        'repartidor' => site_url_admin_module('pedidos_repartidor'),
        'reportero' => site_url_admin_module('publicaciones'),
        default => site_url_admin_module('dashboard_ventas'),
    };
}

/**
 * Menús reservados solo para administrador (aunque estén en usuario_menus_admin).
 */
function panelAdminOnlyMenuPages(): array
{
    return [
        'dashboard_ventas',
        'dashboard_medic',
        'usuarios',
        'productos',
        'categorias',
        'subcategorias',
        'configuracion',
        'establecimientos',
        'menus_admin',
        'menus_portal',
        'publicidad',
        'celebraciones',
        'sorteos',
        'asociados',
        'repartidores',
        'tarifas_zonas',
        'pedidos',
        'pedidos_pagos',
        'pedidos_envio_programado',
        'admision',
        'despacho',
        'transito',
        'entrega',
        'contacto',
        'reportes',
        'cupones',
        'ventas',
        'programar_cita',
        'atenciones',
        'sesiones_lista',
        'historia_clinica',
        'pacientes',
        'servicios_medicos',
        'prog_turnos',
        'agenda_medic',
    ];
}

function isMenuPageAllowedForRole(string $rol, string $currentPage): bool
{
    if ($currentPage === '') {
        return true;
    }
    if ($rol === 'admin') {
        return true;
    }
    if ($rol === 'reportero') {
        return $currentPage === 'publicaciones_dir';
    }
    if (!rolTieneAccesoPanel($rol)) {
        return false;
    }
    return !in_array($currentPage, panelAdminOnlyMenuPages(), true);
}

function normalizeAdminMenuUrl(string $url): string
{
    require_once __DIR__ . '/../../includes/url_helper.php';
    $parts = parse_url($url);
    $isInternal = !isset($parts['scheme']) && !isset($parts['host']) && !str_starts_with($url, '//');
    if (!$isInternal) {
        return '';
    }
    return site_url_admin_menu($url);
}
