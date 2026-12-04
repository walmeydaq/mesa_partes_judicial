<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../includes/api_bootstrap.php';
admin_api_bootstrap(['auth' => 'admin']);

require_once __DIR__ . '/../../../../includes/cuenta_menus_helper.php';
require_once __DIR__ . '/../../../includes/pagination_helper.php';

$action = $_REQUEST['action'] ?? '';

function mc_normalizar_icono(?string $raw): string
{
    $icon = trim((string) $raw);
    $icon = preg_replace('/^(fa[srlbd]?|fa-solid|fa-regular|fa-brands|fa-light|fa-thin)\s+/i', '', $icon) ?? $icon;
    if (!preg_match('/^fa-[a-z0-9-]+$/', $icon)) {
        return 'fa-circle';
    }

    return $icon;
}

/**
 * Filtros compartidos entre listado y reordenamiento.
 *
 * @return array{joinRol: string, whereSql: string, params: array<string, mixed>}
 */
function mc_build_list_filter(PDO $pdo, string $estado, string $rolFiltro): array
{
    $where = [];
    $params = [];

    if ($estado === 'activo' || $estado === 'inactivo') {
        $where[] = 'm.estado = :estado';
        $params[':estado'] = $estado;
    }

    $joinRol = '';
    if ($rolFiltro !== '' && in_array($rolFiltro, cuenta_menus_roles($pdo), true)) {
        $joinRol = ' INNER JOIN menus_cuenta_rol mr_f ON mr_f.id_menu = m.id_menu AND mr_f.rol = :rol_f AND mr_f.activo = 1';
        $params[':rol_f'] = $rolFiltro;
    }

    return [
        'joinRol' => $joinRol,
        'whereSql' => $where !== [] ? ' WHERE ' . implode(' AND ', $where) : '',
        'params' => $params,
    ];
}

try {
    if ($action === 'list' || $action === 'listar') {
        $perPageAllowed = [15, 25, 50, 100];
        $requestedPer = $_GET['per_page'] ?? $_GET['limit'] ?? null;
        $perPage = admin_pagination_allowed_per_page(
            $requestedPer !== null && $requestedPer !== '' ? (int) $requestedPer : null,
            $perPageAllowed
        );
        $pageReq = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;

        $estado = trim((string) ($_GET['estado'] ?? ''));
        $rolFiltro = trim((string) ($_GET['rol'] ?? ''));
        $sortCol = (string) ($_GET['sort'] ?? 'orden');
        $sortDir = strtoupper((string) ($_GET['dir'] ?? 'ASC'));
        $allowedSorts = [
            'orden' => 'm.orden',
            'nombre' => 'm.nombre',
            'slug' => 'm.slug',
            'estado' => 'm.estado',
        ];
        if (!array_key_exists($sortCol, $allowedSorts)) {
            $sortCol = 'orden';
        }
        $orderColSql = $allowedSorts[$sortCol];
        if ($sortDir !== 'ASC' && $sortDir !== 'DESC') {
            $sortDir = 'ASC';
        }

        $filter = mc_build_list_filter($pdo, $estado, $rolFiltro);
        $joinRol = $filter['joinRol'];
        $whereSql = $filter['whereSql'];
        $params = $filter['params'];

        $stmtCount = $pdo->prepare('SELECT COUNT(DISTINCT m.id_menu) FROM menus_cuenta m' . $joinRol . $whereSql);
        $stmtCount->execute($params);
        $totalItems = (int) $stmtCount->fetchColumn();
        $meta = admin_pagination_meta($pageReq, $perPage, $totalItems);

        $sql = 'SELECT m.*
                FROM menus_cuenta m' . $joinRol . $whereSql . '
                ORDER BY ' . $orderColSql . ' ' . $sortDir . ', m.id_menu ASC
                LIMIT ' . (int) $meta['per_page'] . ' OFFSET ' . (int) $meta['offset'];
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $stRoles = $pdo->prepare(
            'SELECT rol, activo FROM menus_cuenta_rol WHERE id_menu = ? ORDER BY rol ASC'
        );
        $rolesPermitidos = cuenta_menus_roles($pdo);

        foreach ($rows as &$row) {
            $stRoles->execute([(int) $row['id_menu']]);
            $rolesRows = $stRoles->fetchAll(PDO::FETCH_ASSOC) ?: [];
            $activos = [];
            foreach ($rolesRows as $rr) {
                $codigo = (string) ($rr['rol'] ?? '');
                if ((int) ($rr['activo'] ?? 0) === 1 && in_array($codigo, $rolesPermitidos, true)) {
                    $activos[] = $codigo;
                }
            }
            $row['roles_activos'] = $activos;
        }
        unset($row);

        echo json_encode([
            'ok' => true,
            'data' => $rows,
            'total_items' => $meta['total_items'],
            'per_page' => $meta['per_page'],
            'page' => $meta['page'],
            'total_pages' => $meta['total_pages'],
            'pages' => $meta['total_pages'],
            'current' => $meta['page'],
            'pagination' => $meta,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'get' || $action === 'obtener') {
        $idMenu = (int) ($_GET['id_menu'] ?? 0);
        if ($idMenu <= 0) {
            throw new RuntimeException('Menú no válido.');
        }

        $stmt = $pdo->prepare('SELECT * FROM menus_cuenta WHERE id_menu = ? LIMIT 1');
        $stmt->execute([$idMenu]);
        $menu = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$menu) {
            throw new RuntimeException('Menú no encontrado.');
        }

        $stRoles = $pdo->prepare('SELECT rol, activo FROM menus_cuenta_rol WHERE id_menu = ?');
        $stRoles->execute([$idMenu]);
        $rolesPermitidos = cuenta_menus_roles($pdo);
        $roles = [];
        foreach ($stRoles->fetchAll(PDO::FETCH_ASSOC) ?: [] as $rr) {
            $codigo = (string) ($rr['rol'] ?? '');
            if (!in_array($codigo, $rolesPermitidos, true)) {
                continue;
            }
            $roles[$codigo] = (int) ($rr['activo'] ?? 0) === 1;
        }

        $menu['roles'] = $roles;

        echo json_encode(['ok' => true, 'data' => $menu], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'save' || $action === 'guardar') {
        $idMenu = (int) ($_POST['id_menu'] ?? 0);
        if ($idMenu <= 0) {
            throw new RuntimeException('Menú no válido.');
        }

        $nombre = trim((string) ($_POST['nombre'] ?? ''));
        if ($nombre === '') {
            throw new RuntimeException('El nombre es obligatorio.');
        }

        $icono = mc_normalizar_icono($_POST['icono'] ?? 'fa-circle');
        $estado = trim((string) ($_POST['estado'] ?? 'activo'));
        if (!in_array($estado, ['activo', 'inactivo'], true)) {
            $estado = 'activo';
        }

        $stmt = $pdo->prepare('SELECT slug, es_sistema, estado FROM menus_cuenta WHERE id_menu = ? LIMIT 1');
        $stmt->execute([$idMenu]);
        $rowMenu = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$rowMenu) {
            throw new RuntimeException('Menú no encontrado.');
        }

        $estadoAnterior = (string) ($rowMenu['estado'] ?? 'activo');
        if ($estado === 'inactivo') {
            $orden = 0;
        } elseif ($estadoAnterior === 'inactivo') {
            $orden = cuenta_menus_max_orden_activos($pdo, $idMenu) + 1;
        } else {
            $orden = max(1, (int) ($_POST['orden'] ?? 1));
        }

        $slug = (string) ($rowMenu['slug'] ?? '');
        if ($slug === 'mi_panel' && $estado === 'inactivo') {
            throw new RuntimeException('«Mi Cuenta» no puede desactivarse globalmente.');
        }

        $rolesPost = $_POST['roles'] ?? [];
        if (!is_array($rolesPost)) {
            $rolesPost = [];
        }
        $rolesActivos = [];
        foreach ($rolesPost as $rol) {
            $rol = trim((string) $rol);
            if (in_array($rol, cuenta_menus_roles($pdo), true)) {
                $rolesActivos[$rol] = true;
            }
        }

        $pdo->beginTransaction();

        $upd = $pdo->prepare(
            'UPDATE menus_cuenta SET nombre = ?, icono = ?, orden = ?, estado = ? WHERE id_menu = ?'
        );
        $upd->execute([$nombre, $icono, $orden, $estado, $idMenu]);

        $insRol = $pdo->prepare(
            'INSERT INTO menus_cuenta_rol (id_menu, rol, activo)
             VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE activo = VALUES(activo)'
        );

        foreach (cuenta_menus_roles($pdo) as $rol) {
            $activo = isset($rolesActivos[$rol]) ? 1 : 0;
            if ($slug === 'mi_panel') {
                $activo = 1;
            }
            $insRol->execute([$idMenu, $rol, $activo]);
        }

        if ($estado === 'inactivo' || $estadoAnterior === 'inactivo') {
            cuenta_menus_reindex_orden($pdo);
        }

        $pdo->commit();
        cuenta_menus_invalidar_cache();

        echo json_encode(['ok' => true, 'msg' => 'Módulo guardado correctamente.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'move_orden') {
        $idMenu = (int) ($_POST['id_menu'] ?? 0);
        $direction = strtolower(trim((string) ($_POST['direction'] ?? '')));
        $estado = trim((string) ($_POST['estado'] ?? ''));
        $rolFiltro = trim((string) ($_POST['rol'] ?? ''));

        if ($idMenu <= 0 || !in_array($direction, ['up', 'down'], true)) {
            throw new RuntimeException('Solicitud de orden inválida.');
        }

        $stMenu = $pdo->prepare('SELECT estado FROM menus_cuenta WHERE id_menu = ? LIMIT 1');
        $stMenu->execute([$idMenu]);
        $menuEstado = (string) ($stMenu->fetchColumn() ?: '');
        if ($menuEstado !== 'activo') {
            throw new RuntimeException('Solo se puede reordenar módulos activos.');
        }

        if ($estado === 'inactivo') {
            throw new RuntimeException('Cambia el filtro a activos para reordenar.');
        }

        $filter = mc_build_list_filter($pdo, 'activo', $rolFiltro);
        $sqlList = 'SELECT m.id_menu
                    FROM menus_cuenta m' . $filter['joinRol'] . $filter['whereSql'] . '
                    ORDER BY m.orden ASC, m.id_menu ASC';
        $stmtList = $pdo->prepare($sqlList);
        $stmtList->execute($filter['params']);
        $filteredIds = array_map('intval', $stmtList->fetchAll(PDO::FETCH_COLUMN) ?: []);

        $index = array_search($idMenu, $filteredIds, true);
        if ($index === false) {
            throw new RuntimeException('Menú no encontrado en el listado actual.');
        }

        $swapIndex = $direction === 'up' ? $index - 1 : $index + 1;
        if ($swapIndex < 0 || $swapIndex >= count($filteredIds)) {
            echo json_encode(['ok' => false, 'msg' => 'No se puede mover más en esa dirección.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $fullIds = cuenta_menus_ids_activos_ordenados($pdo);
        $fullIds = cuenta_menus_swap_ids_lista(
            $fullIds,
            $filteredIds[$index],
            $filteredIds[$swapIndex]
        );

        $pdo->beginTransaction();
        cuenta_menus_asignar_orden_secuencial($pdo, $fullIds);
        $pdo->exec("UPDATE menus_cuenta SET orden = 0 WHERE estado = 'inactivo'");
        $pdo->commit();
        cuenta_menus_invalidar_cache();

        echo json_encode(['ok' => true, 'msg' => 'Orden actualizado.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    throw new RuntimeException('Acción no válida.');
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(400);
    echo json_encode(['ok' => false, 'msg' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
