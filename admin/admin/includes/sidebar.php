<?php
require_once __DIR__ . '/../../includes/security_helper.php';
require_once __DIR__ . '/../../includes/url_helper.php';
require_once __DIR__ . '/../../includes/usuario_rol_helper.php';
require_once __DIR__ . '/admin_assets.php';
    // admin/sidebar.php
    $usuario = $_SESSION['usuario'] ?? [];
    $id_est_actual = $_SESSION['id_establecimiento'] ?? 0;
    $currentPage = $currentPage ?? '';
    require_once __DIR__ . '/authz_menu.php';
    require_once __DIR__ . '/panel_auth.php';
    require_once __DIR__ . '/menus_admin_helper.php';
    require_once __DIR__ . '/menu_badges_helper.php';

    $menuBadges = [];
    try {
        if (!isset($pdo) || !($pdo instanceof PDO)) {
            global $pdo;
        }
        if (isset($pdo) && $pdo instanceof PDO) {
            $menuBadges = admin_menu_badges_conteos($pdo);
        }
    } catch (Throwable $e) {
        error_log('menu_badges: ' . $e->getMessage());
        $menuBadges = [];
    }

    // USAR LA VARIABLE GLOBAL YA CARGADA
    $nombreEmpresa = $webConfig['titulo_web'] ?? 'SISMYPE';
    $logoEmpresa = $webConfig['url_logo'] ?? '';

    // 2. Obtener locales permitidos
    $locales_permitidos = [];
    $sessionUserId = resolveSessionUserId($usuario);
    if ($sessionUserId > 0) {
        assignPrincipalEstablecimientoIfEmpty($pdo, $sessionUserId);
        $stmtLoc = $pdo->prepare("SELECT e.id_establecimiento, e.nombre 
                                FROM establecimientos e 
                                INNER JOIN usuario_establecimientos ue ON e.id_establecimiento = ue.id_establecimiento 
                                WHERE ue.id_usuario = ? AND e.estado = 1
                                ORDER BY ue.es_principal DESC, e.nombre ASC");
        $stmtLoc->execute([$sessionUserId]);
        $locales_permitidos = $stmtLoc->fetchAll(PDO::FETCH_ASSOC);
    }

    // Si la sesión no tiene local pero el usuario sí, rehidratar (evita selects/series vacíos)
    if ((int) $id_est_actual <= 0 && $locales_permitidos !== []) {
        $id_est_actual = (int) ($locales_permitidos[0]['id_establecimiento'] ?? 0);
        if ($id_est_actual > 0) {
            $_SESSION['id_establecimiento'] = $id_est_actual;
        }
    }

    // 3. CARGA DINÁMICA DEL MENÚ
    $menus_db = [];
    try {
        $idUsuario = $sessionUserId;
        $rolUsuario = (string)($usuario['rol'] ?? '');
        $idGiroConfig = getConfiguracionIdGiro($pdo);
        $ordenExpr = menus_admin_orden_expr($pdo, (int) ($idGiroConfig ?? 0));
        $joinGiro = ($idGiroConfig !== null && menus_admin_giros_tiene_orden($pdo))
            ? ' INNER JOIN menus_admin_giros mag ON mag.id_menu = m.id_menu AND mag.id_giro = :id_giro'
            : '';

        $stmtMenu = $pdo->prepare("SELECT m.*
                                   FROM menus_admin m
                                   INNER JOIN usuario_menus_admin uma ON uma.id_menu = m.id_menu
                                   {$joinGiro}
                                   WHERE m.estado = 'activo'
                                     AND uma.id_usuario = :id_usuario
                                     AND uma.puede_ver = 1
                                   ORDER BY {$ordenExpr} ASC, m.id_menu ASC");
        $stmtMenu->bindValue(':id_usuario', $idUsuario, PDO::PARAM_INT);
        if ($joinGiro !== '') {
            $stmtMenu->bindValue(':id_giro', $idGiroConfig, PDO::PARAM_INT);
        }
        $stmtMenu->execute();
        $menus_db = $stmtMenu->fetchAll(PDO::FETCH_ASSOC);

        // Compatibilidad: menús por defecto si no hay asignación
        if (empty($menus_db) && $rolUsuario === 'admin') {
            $sqlAll = 'SELECT m.* FROM menus_admin m';
            if ($joinGiro !== '') {
                $sqlAll .= ' INNER JOIN menus_admin_giros mag ON mag.id_menu = m.id_menu AND mag.id_giro = :id_giro';
            }
            $sqlAll .= " WHERE m.estado = 'activo' ORDER BY {$ordenExpr} ASC, m.id_menu ASC";
            $stmtAll = $pdo->prepare($sqlAll);
            if ($joinGiro !== '') {
                $stmtAll->bindValue(':id_giro', $idGiroConfig, PDO::PARAM_INT);
            }
            $stmtAll->execute();
            $menus_db = $stmtAll->fetchAll(PDO::FETCH_ASSOC);
        } elseif (empty($menus_db) && rolTieneAccesoPanel($rolUsuario)) {
            $pages = panelDefaultMenuPages($rolUsuario);
            if ($pages !== []) {
                $placeholders = implode(',', array_fill(0, count($pages), '?'));
                $sqlRole = 'SELECT m.* FROM menus_admin m';
                if ($joinGiro !== '') {
                    $sqlRole .= ' INNER JOIN menus_admin_giros mag ON mag.id_menu = m.id_menu AND mag.id_giro = ?';
                }
                $sqlRole .= " WHERE m.estado = 'activo' AND m.current_page IN ($placeholders) ORDER BY {$ordenExpr} ASC, m.id_menu ASC";
                $stmtRole = $pdo->prepare($sqlRole);
                $paramsRole = $joinGiro !== '' ? array_merge([$idGiroConfig], $pages) : $pages;
                $stmtRole->execute($paramsRole);
                $menus_db = $stmtRole->fetchAll(PDO::FETCH_ASSOC);
            }
        }
    } catch (Exception $e) {
        error_log("Error al cargar menús: " . $e->getMessage());
    }

    // Guardia central: evita acceso directo a módulos sin permiso
    try {
        $idUsuarioAuthz = $sessionUserId;
        $rolAuthz = (string)($usuario['rol'] ?? '');
        if ($currentPage !== '' && !userCanAccessCurrentPage($pdo, $idUsuarioAuthz, $rolAuthz, $currentPage)) {
            $destino = getFirstAllowedMenuUrl($pdo, $idUsuarioAuthz, $rolAuthz);
            $currentUri = $_SERVER['REQUEST_URI'] ?? '';
            if ($currentUri !== '' && str_contains($currentUri, $destino)) {
                http_response_code(403);
                echo '<div style="padding:20px;color:#b91c1c;">Acceso no autorizado al módulo.</div>';
                exit;
            }
            if (!headers_sent()) {
                header('Location: ' . $destino);
                exit;
            }
            echo '<script>window.location.href=' . json_encode($destino, JSON_UNESCAPED_UNICODE) . ';</script>';
            exit;
        }
    } catch (Exception $e) {
        http_response_code(403);
        echo '<div style="padding:20px;color:#b91c1c;">Acceso no autorizado al módulo.</div>';
        exit;
    }
?>

<aside class="admin-sidebar" id="admin-sidebar">
    <div class="sidebar-top-section">
        <button id="btn-toggle-desktop" class="desktop-toggle-btn" title="Contraer menú">
            <i class="fas fa-chevron-left"></i>
        </button>
        <button class="hamburger-btn" id="hamburger-btn" aria-label="Menu">
            <i class="fas fa-bars"></i>
        </button>
        
        <div class="admin-brand">
            <?php if (!empty($logoEmpresa)): ?>
                <img src="/<?= htmlspecialchars(ltrim(str_replace('\\', '/', $logoEmpresa), '/')) ?>" alt="Logo" style="max-height: 32px; margin-right: 8px;">
            <?php endif; ?>
            <span class="brand-name"><?php echo htmlspecialchars($nombreEmpresa); ?></span>
        </div>

        <div class="admin-user-mini" style="flex-direction: column; align-items: flex-start; gap: 8px; border-radius: 12px; padding: 12px; background: rgba(15, 23, 42, 0.7); margin-top: 10px;">
            <div style="display:flex; align-items:center; gap:10px;">
                <div class="mini-avatar"><?php echo strtoupper($usuario['nombres'][0] ?? 'A'); ?></div>
                <div class="mini-info">
                    <div class="mini-name"><?php echo htmlspecialchars(($usuario['nombres'] ?? '') . ' ' . ($usuario['apellidos'] ?? '')); ?></div>
                    <div class="mini-role"><?php echo htmlspecialchars(usuario_rol_etiqueta((string)($usuario['rol'] ?? '')), ENT_QUOTES, 'UTF-8'); ?></div>
                </div>
            </div>
            
            <?php if (count($locales_permitidos) > 1): ?>
            <div style="width: 100%; border-top: 1px solid rgba(255,255,255,0.1); padding-top: 8px; margin-top: 4px;">
                <label style="font-size: 0.65rem; color: #9ca3af; text-transform: uppercase; font-weight: bold; display: block; margin-bottom: 4px;">Local de Trabajo:</label>
                <select id="cambiar-establecimiento-global" class="filter-input" style="width: 100%; font-size: 0.8rem; background: #1f2937; color: white; border: 1px solid #374151; border-radius: 6px; padding: 4px; height: 32px; cursor: pointer; outline: none;">
                    <?php foreach ($locales_permitidos as $loc): ?>
                        <option value="<?= $loc['id_establecimiento'] ?>" <?= ($loc['id_establecimiento'] == $id_est_actual) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($loc['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <nav class="admin-menu" id="sidebar-nav">
        <?php foreach ($menus_db as $menu):
            if (!isMenuPageAllowedForRole($rolUsuario, (string) ($menu['current_page'] ?? ''))) {
                continue;
            }
        ?>
            <a href="<?= htmlspecialchars(site_url_admin_menu((string) $menu['url'])) ?>" 
               class="menu-link <?= ($currentPage === $menu['current_page']) ? 'active' : ''; ?>">
                <i class="<?= htmlspecialchars($menu['icono']) ?>"></i> 
                <span class="menu-link__label"><?= htmlspecialchars($menu['nombre']) ?></span>
                <?= admin_menu_badge_markup_for_item($menu, $menuBadges) ?>
            </a>
        <?php endforeach; ?>

        <div style="margin-top: auto; border-top: 1px solid rgba(255,255,255,0.1); padding-top: 10px;">
            <a href="<?= htmlspecialchars(site_url('cuenta')) ?>" class="menu-link secondary">
                <i class="fas fa-user-circle"></i> <span class="menu-link__label">Mi cuenta</span>
            </a>
            <a href="<?= htmlspecialchars(admin_url('includes/logout.php')) ?>" class="menu-link secondary" style="color: #f87171;">
                <i class="fas fa-sign-out-alt"></i> <span class="menu-link__label">Cerrar Sesión</span>
            </a>
        </div>
    </nav>
</aside>

<script src="<?= autoVer('../../js/sidebar.js') ?>" defer></script>
<script src="<?= autoVer('../../js/sidebar_mobile.js') ?>" defer></script>