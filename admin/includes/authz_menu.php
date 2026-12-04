<?php
declare(strict_types=1);

require_once __DIR__ . '/panel_auth.php';

/**
 * Compatibilidad entre sesiones de login web (id) y admin (id_usuario).
 */
function resolveSessionUserId(array $usuario): int
{
    $idUsuario = (int)($usuario['id_usuario'] ?? 0);
    if ($idUsuario > 0) {
        return $idUsuario;
    }
    return (int)($usuario['id'] ?? 0);
}

/**
 * Devuelve páginas current_page habilitadas para un usuario.
 * Compatibilidad: si no existen asignaciones y rol=admin, devuelve todas las activas.
 */
function getAllowedMenuPages(PDO $pdo, int $idUsuario, string $rol): array
{
    if ($idUsuario <= 0) {
        return [];
    }

    $stmt = $pdo->prepare("SELECT m.current_page
                           FROM menus_admin m
                           INNER JOIN usuario_menus_admin uma ON uma.id_menu = m.id_menu
                           WHERE m.estado = 'activo'
                             AND uma.id_usuario = :id_usuario
                             AND uma.puede_ver = 1");
    $stmt->execute([':id_usuario' => $idUsuario]);
    $pages = $stmt->fetchAll(PDO::FETCH_COLUMN);
    $pages = array_values(array_filter(array_map('strval', $pages)));

    if (!empty($pages) || $rol !== 'admin') {
        return $pages;
    }

    $stmtAll = $pdo->query("SELECT current_page FROM menus_admin WHERE estado = 'activo'");
    $allPages = $stmtAll->fetchAll(PDO::FETCH_COLUMN);
    return array_values(array_filter(array_map('strval', $allPages)));
}

/**
 * Obtiene URL destino permitida para el usuario.
 */
function getFirstAllowedMenuUrl(PDO $pdo, int $idUsuario, string $rol): string
{
    $orderBy = $rol === 'admin'
        ? 'm.es_inicio DESC, m.orden ASC, m.id_menu ASC'
        : 'm.orden ASC, m.id_menu ASC';

    $stmt = $pdo->prepare("SELECT m.url, m.current_page
                           FROM menus_admin m
                           INNER JOIN usuario_menus_admin uma ON uma.id_menu = m.id_menu
                           WHERE m.estado = 'activo'
                             AND uma.id_usuario = :id_usuario
                             AND uma.puede_ver = 1
                           ORDER BY $orderBy");
    $stmt->execute([':id_usuario' => $idUsuario]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rows as $row) {
        $currentPage = (string) ($row['current_page'] ?? '');
        if (!isMenuPageAllowedForRole($rol, $currentPage)) {
            continue;
        }
        $normalized = normalizeAdminMenuUrl((string) ($row['url'] ?? ''));
        if ($normalized !== '') {
            return $normalized;
        }
    }

    if ($rol === 'admin') {
        $stmtAdmin = $pdo->query("SELECT url, current_page
                                  FROM menus_admin
                                  WHERE estado = 'activo'
                                  ORDER BY es_inicio DESC, orden ASC, id_menu ASC");
        foreach ($stmtAdmin->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $normalized = normalizeAdminMenuUrl((string) ($row['url'] ?? ''));
            if ($normalized !== '') {
                return $normalized;
            }
        }
    }

    return panelDefaultEntryUrl($rol);
}

function userCanAccessCurrentPage(PDO $pdo, int $idUsuario, string $rol, string $currentPage): bool
{
    if ($currentPage === '') {
        return true;
    }
    if (!isMenuPageAllowedForRole($rol, $currentPage)) {
        return false;
    }
    $allowedPages = getAllowedMenuPages($pdo, $idUsuario, $rol);
    return in_array($currentPage, $allowedPages, true);
}
