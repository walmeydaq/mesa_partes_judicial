<?php
declare(strict_types=1);

require_once __DIR__ . '/url_helper.php';
require_once __DIR__ . '/cache_helper.php';

/** Roles configurables en admin (activos en catálogo de usuario). */
function cuenta_menus_roles(?PDO $pdo = null): array
{
    static $fallback = ['usuario', 'afiliado', 'admin', 'asociado', 'repartidor'];

    if (!$pdo instanceof PDO && isset($GLOBALS['pdo']) && $GLOBALS['pdo'] instanceof PDO) {
        $pdo = $GLOBALS['pdo'];
    }

    if ($pdo instanceof PDO) {
        require_once __DIR__ . '/usuario_rol_helper.php';
        if (usuario_roles_catalogo_tabla_existe($pdo)) {
            $rows = usuario_roles_catalogo_listar($pdo, true);
            $codigos = array_values(array_map(
                static fn(array $row): string => (string) ($row['codigo'] ?? ''),
                $rows
            ));
            $codigos = array_values(array_filter($codigos, static fn(string $c): bool => $c !== ''));
            if ($codigos !== []) {
                return $codigos;
            }
        }
    }

    return $fallback;
}

/**
 * Etiquetas legibles de roles para menús de cuenta.
 *
 * @return array<string, string>
 */
function cuenta_menus_roles_etiquetas(?PDO $pdo = null): array
{
    if (!$pdo instanceof PDO && isset($GLOBALS['pdo']) && $GLOBALS['pdo'] instanceof PDO) {
        $pdo = $GLOBALS['pdo'];
    }

    require_once __DIR__ . '/usuario_rol_helper.php';

    $map = [];
    foreach (cuenta_menus_roles($pdo) as $codigo) {
        $map[$codigo] = usuario_rol_etiqueta($codigo, $pdo);
    }

    return $map;
}

/** Secciones de perfil/cuenta siempre visibles y accesibles (no en BD). */
function cuenta_menus_fijos(): array
{
    return ['mi_cuenta', 'mis_direcciones', 'cambiar_password', 'desactivar_cuenta'];
}

/** Ítems del menú lateral «Perfil» (padre). */
function cuenta_menus_fijos_definicion(): array
{
    return [
        [
            'slug' => 'mi_cuenta',
            'nombre' => 'Mi Cuenta',
            'icono' => 'fa-user',
            'grupo' => 'perfil',
        ],
    ];
}

/**
 * Submenú interno de /cuenta/mi_cuenta.
 *
 * @return list<array{slug:string,nombre:string,icono:string,danger?:bool}>
 */
function cuenta_menus_mi_cuenta_subitems(): array
{
    return [
        [
            'slug' => 'mi_cuenta',
            'nombre' => 'Mis datos',
            'icono' => 'fa-id-card',
        ],
        [
            'slug' => 'mis_direcciones',
            'nombre' => 'Mis direcciones',
            'icono' => 'fa-map-marker-alt',
        ],
        [
            'slug' => 'cambiar_password',
            'nombre' => 'Cambiar contraseña',
            'icono' => 'fa-key',
        ],
        [
            'slug' => 'desactivar_cuenta',
            'nombre' => 'Desactivar cuenta',
            'icono' => 'fa-user-slash',
            'danger' => true,
        ],
    ];
}

/** Indica si la sección actual pertenece al área Mi Cuenta. */
function cuenta_menus_es_area_mi_cuenta(string $section): bool
{
    $section = preg_replace('/[^a-z0-9_]/', '', strtolower(trim($section))) ?? '';
    if ($section === 'mis_datos') {
        $section = 'mi_cuenta';
    }

    return in_array($section, cuenta_menus_fijos(), true);
}

/** Renderiza el menú de pestañas dentro de Mi Cuenta. */
function cuenta_menus_render_mi_cuenta_tabs(string $sectionActiva): void
{
    $sectionActiva = preg_replace('/[^a-z0-9_]/', '', strtolower(trim($sectionActiva))) ?? '';
    if ($sectionActiva === 'mis_datos') {
        $sectionActiva = 'mi_cuenta';
    }

    echo '<nav class="cuenta-mi-cuenta-tabs" role="tablist" aria-label="Opciones de Mi Cuenta">';
    foreach (cuenta_menus_mi_cuenta_subitems() as $item) {
        $slug = (string) ($item['slug'] ?? '');
        $active = $sectionActiva === $slug;
        $danger = !empty($item['danger']);
        $cls = 'cuenta-mi-cuenta-tabs__btn';
        if ($active) {
            $cls .= ' is-active';
        }
        if ($danger) {
            $cls .= ' is-danger';
        }
        $icono = (string) ($item['icono'] ?? 'fa-circle');
        if (!preg_match('/^fa-[a-z0-9-]+$/', $icono)) {
            $icono = 'fa-circle';
        }
        echo '<a class="' . $cls . '" role="tab" aria-selected="' . ($active ? 'true' : 'false') . '"'
            . ' href="' . htmlspecialchars(site_url_cuenta($slug), ENT_QUOTES, 'UTF-8') . '">';
        echo '<i class="fas ' . htmlspecialchars($icono, ENT_QUOTES, 'UTF-8') . '" aria-hidden="true"></i> ';
        echo '<span>' . htmlspecialchars((string) ($item['nombre'] ?? ''), ENT_QUOTES, 'UTF-8') . '</span>';
        echo '</a>';
    }
    echo '</nav>';
}

/** Sub-rutas que heredan el permiso del menú padre. */
function cuenta_menus_seccion_padre(string $section): string
{
    $section = preg_replace('/[^a-z0-9_]/', '', strtolower(trim($section))) ?? '';

    $map = [
        'publicar_evento' => 'mis_eventos',
        'publicar_alerta' => 'mis_alertas',
        'publicar_se_busca' => 'mis_se_busca',
        'legajo_expedientes' => 'legajos',
        'publicar_empleo' => 'mis_empleos',
        'publicar_producto' => 'marketplace',
        'publicar_sorteo' => 'mis_sorteos',
        'editar_directorio' => 'mi_directorio',
        'gestionar_catalogo' => 'mis_catalogos',
        'editar_guia' => 'mi_guia',
        'mis_direcciones' => 'mi_cuenta',
        'cambiar_password' => 'mi_cuenta',
        'desactivar_cuenta' => 'mi_cuenta',
        'mis_datos' => 'mi_cuenta',
    ];

    return $map[$section] ?? $section;
}

/** Secciones hijas que marcan activo el menú padre. */
function cuenta_menus_secciones_hijas(string $slug): array
{
    $map = [
        'mis_eventos' => ['publicar_evento'],
        'mis_alertas' => ['publicar_alerta'],
        'mis_se_busca' => ['publicar_se_busca'],
        'legajos' => ['legajo_expedientes'],
        'mis_empleos' => ['publicar_empleo'],
        'marketplace' => ['publicar_producto'],
        'mis_sorteos' => ['publicar_sorteo'],
        'mi_directorio' => ['editar_directorio'],
        'mis_catalogos' => ['gestionar_catalogo'],
        'mi_guia' => ['editar_guia'],
        'mis_celebraciones' => [],
        'mi_cuenta' => ['mis_direcciones', 'cambiar_password', 'desactivar_cuenta', 'mis_datos'],
    ];

    return $map[$slug] ?? [];
}

function cuenta_menus_menu_activo(string $slug, string $sectionActiva): bool
{
    if ($slug === $sectionActiva) {
        return true;
    }

    return in_array($sectionActiva, cuenta_menus_secciones_hijas($slug), true);
}

function cuenta_menus_normalizar_rol(?string $rol, ?PDO $pdo = null): string
{
    $rol = strtolower(trim((string) $rol));
    if ($rol === '' || !in_array($rol, cuenta_menus_roles($pdo), true)) {
        return 'usuario';
    }

    return $rol;
}

/**
 * @return list<array<string, mixed>>
 */
function cuenta_menus_para_rol(PDO $pdo, string $rol): array
{
    $rol = cuenta_menus_normalizar_rol($rol, $pdo);
    $cacheKey = 'cuenta_menus_rol_' . $rol;

    return cache_remember($cacheKey, 300, static function () use ($pdo, $rol): array {
        $sql = "SELECT m.id_menu, m.slug, m.nombre, m.icono, m.grupo, m.orden, m.estado, m.es_sistema
                FROM menus_cuenta m
                INNER JOIN menus_cuenta_rol mr ON mr.id_menu = m.id_menu AND mr.rol = :rol AND mr.activo = 1
                WHERE m.estado = 'activo'
                ORDER BY m.orden ASC, m.id_menu ASC";
        $st = $pdo->prepare($sql);
        $st->execute([':rol' => $rol]);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];

        foreach ($rows as &$row) {
            $row['slug'] = (string) ($row['slug'] ?? '');
            $row['nombre'] = (string) ($row['nombre'] ?? '');
            $row['icono'] = (string) ($row['icono'] ?? 'fa-circle');
            $row['url'] = site_url_cuenta($row['slug']);
        }
        unset($row);

        return $rows;
    });
}

/**
 * @param list<array<string, mixed>> $menus
 * @param array<string, mixed> $ctx
 * @return list<array<string, mixed>>
 */
function cuenta_menus_filtrar_runtime(array $menus, array $ctx = []): array
{
    return array_values($menus);
}

/**
 * @param list<array<string, mixed>> $menus
 */
function cuenta_menus_tiene_slug(array $menus, string $slug): bool
{
    $slug = preg_replace('/[^a-z0-9_]/', '', strtolower(trim($slug))) ?? '';
    if ($slug === '') {
        return false;
    }

    foreach ($menus as $menu) {
        if ((string) ($menu['slug'] ?? '') === $slug) {
            return true;
        }
    }

    return false;
}

/**
 * @return list<int>
 */
function cuenta_menus_ids_activos_ordenados(PDO $pdo): array
{
    $rows = $pdo->query(
        "SELECT id_menu FROM menus_cuenta
         WHERE estado = 'activo'
         ORDER BY orden ASC, id_menu ASC"
    )->fetchAll(PDO::FETCH_COLUMN) ?: [];

    return array_map('intval', $rows);
}

function cuenta_menus_max_orden_activos(PDO $pdo, ?int $excludeId = null): int
{
    $sql = "SELECT COALESCE(MAX(orden), 0) FROM menus_cuenta WHERE estado = 'activo'";
    $params = [];
    if ($excludeId !== null && $excludeId > 0) {
        $sql .= ' AND id_menu <> :id';
        $params[':id'] = $excludeId;
    }
    $st = $pdo->prepare($sql);
    $st->execute($params);

    return max(0, (int) $st->fetchColumn());
}

function cuenta_menus_reindex_orden(PDO $pdo): void
{
    $pdo->exec("UPDATE menus_cuenta SET orden = 0 WHERE estado = 'inactivo'");

    $ids = cuenta_menus_ids_activos_ordenados($pdo);
    $stmt = $pdo->prepare('UPDATE menus_cuenta SET orden = ? WHERE id_menu = ?');
    $orden = 1;
    foreach ($ids as $idMenu) {
        $stmt->execute([$orden, $idMenu]);
        $orden++;
    }
}

/**
 * @param list<int> $fullIds
 * @return list<int>
 */
function cuenta_menus_swap_ids_lista(array $fullIds, int $idA, int $idB): array
{
    $posA = array_search($idA, $fullIds, true);
    $posB = array_search($idB, $fullIds, true);
    if ($posA === false || $posB === false) {
        return $fullIds;
    }

    $temp = $fullIds[$posA];
    $fullIds[$posA] = $fullIds[$posB];
    $fullIds[$posB] = $temp;

    return $fullIds;
}

/**
 * @param list<int> $ids
 */
function cuenta_menus_asignar_orden_secuencial(PDO $pdo, array $ids): void
{
    $stmt = $pdo->prepare('UPDATE menus_cuenta SET orden = ? WHERE id_menu = ?');
    $orden = 1;
    foreach ($ids as $idMenu) {
        $stmt->execute([$orden, (int) $idMenu]);
        $orden++;
    }
}

/**
 * Icono Font Awesome (clase fa-*) del menú de cuenta por slug de sección.
 * Las sub-rutas (publicar_evento, editar_guia, etc.) usan el icono del menú padre.
 *
 * @param list<array<string, mixed>> $menus
 */
function cuenta_menu_icono_por_slug(string $slug, array $menus): string
{
    $slug = cuenta_menus_seccion_padre($slug);

    foreach ($menus as $menu) {
        if ((string) ($menu['slug'] ?? '') === $slug) {
            $icono = (string) ($menu['icono'] ?? '');
            if (preg_match('/^fa-[a-z0-9-]+$/', $icono)) {
                return $icono;
            }
            break;
        }
    }

    foreach (cuenta_menus_fijos_definicion() as $fijo) {
        if ((string) ($fijo['slug'] ?? '') === $slug) {
            $icono = (string) ($fijo['icono'] ?? 'fa-circle');
            if (preg_match('/^fa-[a-z0-9-]+$/', $icono)) {
                return $icono;
            }
        }
    }

    return 'fa-circle';
}

/**
 * @param array<string, mixed> $ctx
 */
function cuenta_usuario_puede_seccion(PDO $pdo, string $rol, string $section, array $ctx = []): bool
{
    $section = preg_replace('/[^a-z0-9_]/', '', strtolower(trim($section))) ?? '';
    if ($section === '') {
        return false;
    }

    if (in_array($section, cuenta_menus_fijos(), true)) {
        return true;
    }

    if ($section === 'mi_panel' || $section === 'panel_cuenta' || $section === 'dashboard_cuenta') {
        return true;
    }

    $slugPadre = cuenta_menus_seccion_padre($section);
    $menus = cuenta_menus_filtrar_runtime(cuenta_menus_para_rol($pdo, $rol), $ctx);

    foreach ($menus as $menu) {
        if ((string) ($menu['slug'] ?? '') === $slugPadre) {
            return true;
        }
    }

    return false;
}

function cuenta_menus_invalidar_cache(?PDO $pdo = null): void
{
    if (!$pdo instanceof PDO && isset($GLOBALS['pdo']) && $GLOBALS['pdo'] instanceof PDO) {
        $pdo = $GLOBALS['pdo'];
    }

    $roles = cuenta_menus_roles($pdo);
    if ($pdo instanceof PDO) {
        try {
            $extra = $pdo->query('SELECT DISTINCT rol FROM menus_cuenta_rol')->fetchAll(PDO::FETCH_COLUMN) ?: [];
            $roles = array_values(array_unique(array_merge(
                $roles,
                array_map(static fn($r): string => (string) $r, $extra)
            )));
        } catch (Throwable $e) {
            /* ignore */
        }
    }

    foreach ($roles as $rol) {
        cache_delete('cuenta_menus_rol_' . $rol);
    }
}

/**
 * @param list<array<string, mixed>> $menus
 * @param array{variant?: string, csrf_token?: string} $opts
 */
function cuenta_menus_render_nav(array $menus, string $sectionActiva, array $opts = []): void
{
    $variant = (string) ($opts['variant'] ?? 'sidebar');
    $csrfToken = (string) ($opts['csrf_token'] ?? '');

    if ($variant === 'drawer') {
        cuenta_menus_render_drawer($menus, $sectionActiva, is_array($opts) ? $opts : []);
        return;
    }

    echo '<div class="user-panel-nav-group">';
    foreach ($menus as $menu) {
        $slug = (string) ($menu['slug'] ?? '');
        $active = cuenta_menus_menu_activo($slug, $sectionActiva) ? ' active' : '';
        $icono = preg_match('/^fa-[a-z0-9-]+$/', (string) ($menu['icono'] ?? ''))
            ? (string) $menu['icono']
            : 'fa-circle';
        echo '<a class="menu-item' . $active . '" href="' . htmlspecialchars(site_url_cuenta($slug), ENT_QUOTES, 'UTF-8') . '">';
        echo '<span class="menu-item__icon" aria-hidden="true"><i class="fas ' . htmlspecialchars($icono, ENT_QUOTES, 'UTF-8') . '"></i></span>';
        echo '<span class="menu-item__text">' . htmlspecialchars((string) ($menu['nombre'] ?? ''), ENT_QUOTES, 'UTF-8') . '</span>';
        echo '</a>';
    }
    echo '</div>';

    echo '<div class="user-panel-nav-group">';
    echo '<p class="user-panel-nav-label">Perfil</p>';
    foreach (cuenta_menus_fijos_definicion() as $fijo) {
        if (($fijo['grupo'] ?? '') !== 'perfil') {
            continue;
        }
        $slug = (string) $fijo['slug'];
        $active = cuenta_menus_menu_activo($slug, $sectionActiva) ? ' active' : '';
        $icono = (string) $fijo['icono'];
        echo '<a class="menu-item' . $active . '" href="' . htmlspecialchars(site_url_cuenta($slug), ENT_QUOTES, 'UTF-8') . '">';
        echo '<span class="menu-item__icon" aria-hidden="true"><i class="fas ' . htmlspecialchars($icono, ENT_QUOTES, 'UTF-8') . '"></i></span>';
        echo '<span class="menu-item__text">' . htmlspecialchars((string) $fijo['nombre'], ENT_QUOTES, 'UTF-8') . '</span>';
        echo '</a>';
    }
    echo '</div>';

    echo '<div class="user-panel-nav-group user-panel-nav-group--footer">';
    echo '<button type="button" class="menu-item danger" id="sidebar-logout" data-csrf="' . htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') . '">';
    echo '<span class="menu-item__icon" aria-hidden="true"><i class="fas fa-sign-out-alt"></i></span>';
    echo '<span class="menu-item__text">Cerrar sesión</span>';
    echo '</button>';
    echo '</div>';
}

/**
 * @param list<array<string, mixed>> $menus
 * @param array{include_logout?: bool} $opts
 */
function cuenta_menus_render_drawer(array $menus, string $sectionActiva, array $opts = []): void
{
    $includeLogout = !empty($opts['include_logout']);
    foreach ($menus as $menu) {
        $slug = (string) ($menu['slug'] ?? '');
        $active = cuenta_menus_menu_activo($slug, $sectionActiva) ? ' active' : '';
        $icono = preg_match('/^fa-[a-z0-9-]+$/', (string) ($menu['icono'] ?? ''))
            ? (string) $menu['icono']
            : 'fa-circle';
        echo '<li><a href="' . htmlspecialchars(site_url_cuenta($slug), ENT_QUOTES, 'UTF-8') . '" class="' . trim($active) . '">';
        echo '<i class="fas ' . htmlspecialchars($icono, ENT_QUOTES, 'UTF-8') . '" style="width:20px; text-align:center;"></i> ';
        echo htmlspecialchars((string) ($menu['nombre'] ?? ''), ENT_QUOTES, 'UTF-8');
        echo '</a></li>';
    }

    echo '<li class="drawer-separator"></li>';
    echo '<li class="drawer-nav-label">Perfil</li>';
    foreach (cuenta_menus_fijos_definicion() as $fijo) {
        if (($fijo['grupo'] ?? '') !== 'perfil') {
            continue;
        }
        $slug = (string) $fijo['slug'];
        $active = cuenta_menus_menu_activo($slug, $sectionActiva) ? ' active' : '';
        $icono = (string) $fijo['icono'];
        echo '<li><a href="' . htmlspecialchars(site_url_cuenta($slug), ENT_QUOTES, 'UTF-8') . '" class="' . trim($active) . '">';
        echo '<i class="fas ' . htmlspecialchars($icono, ENT_QUOTES, 'UTF-8') . '" style="width:20px; text-align:center;"></i> ';
        echo htmlspecialchars((string) $fijo['nombre'], ENT_QUOTES, 'UTF-8');
        echo '</a></li>';
    }

    echo '<li class="drawer-separator"></li>';
    if ($includeLogout) {
        echo '<li><button type="button" id="drawer-logout" class="drawer-logout-btn">';
        echo '<i class="fas fa-sign-out-alt"></i> Cerrar sesión';
        echo '</button></li>';
    }
}
