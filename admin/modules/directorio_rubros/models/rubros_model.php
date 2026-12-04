<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../includes/api_bootstrap.php';
admin_api_bootstrap(['auth' => 'admin']);
require_once __DIR__ . '/../../../includes/pagination_helper.php';
require_once __DIR__ . '/../../../../includes/directorio_horario_helper.php';
require_once __DIR__ . '/../../../../includes/directorio_rubro_grupo_helper.php';
require_once __DIR__ . '/../../../../includes/cache_helper.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? $_POST['action'] ?? 'list';

function rubro_post_str(string $key, ?string $default = null): ?string
{
    if (!array_key_exists($key, $_POST)) {
        return $default;
    }
    $v = trim((string) $_POST[$key]);
    return $v === '' ? $default : $v;
}

function rubro_post_int(string $key, int $default = 0): int
{
    if (!array_key_exists($key, $_POST)) {
        return $default;
    }
    $v = trim((string) $_POST[$key]);
    if ($v === '') {
        return $default;
    }
    return (int) $v;
}

function rubro_normalizar_icono(?string $raw): string
{
    $icon = trim((string) $raw);
    $icon = preg_replace('/^(fa[srlbd]?|fa-solid|fa-regular|fa-brands|fa-light|fa-thin)\s+/i', '', $icon) ?? $icon;
    if (!preg_match('/^fa-[a-z0-9-]+$/', $icon)) {
        return 'fa-store';
    }
    return $icon;
}

function rubro_slug_unico(PDO $pdo, string $base, ?int $excludeId = null): string
{
    $slug = directorio_slugify($base);
    if ($slug === 'afiliado' && trim($base) === '') {
        $slug = 'rubro';
    }
    $candidate = $slug;
    $n = 1;
    while (true) {
        $sql = 'SELECT id_rubro FROM directorio_rubro WHERE slug = ?';
        $params = [$candidate];
        if ($excludeId !== null && $excludeId > 0) {
            $sql .= ' AND id_rubro != ?';
            $params[] = $excludeId;
        }
        $sql .= ' LIMIT 1';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        if (!$stmt->fetchColumn()) {
            return $candidate;
        }
        $candidate = $slug . '-' . $n;
        $n++;
    }
}

try {
    if ($method === 'GET' && $action === 'grupo_list') {
        $sortCol = $_GET['sort'] ?? 'orden';
        $sortDir = strtoupper((string) ($_GET['dir'] ?? 'ASC'));

        $allowedSorts = [
            'id_grupo' => 'g.id_grupo',
            'nombre' => 'g.nombre',
            'slug' => 'g.slug',
            'icono' => 'g.icono',
            'orden' => 'g.orden',
            'estado' => 'g.estado',
            'mostrar_portada' => 'g.mostrar_portada',
            'total_rubros' => 'total_rubros',
        ];
        if (!array_key_exists($sortCol, $allowedSorts)) {
            $sortCol = 'orden';
        }
        $orderColSql = $allowedSorts[$sortCol];
        if ($sortDir !== 'ASC' && $sortDir !== 'DESC') {
            $sortDir = 'ASC';
        }

        $perPageAllowed = [15, 25, 50, 100];
        $requestedPer = $_GET['per_page'] ?? $_GET['limit'] ?? null;
        $perPage = admin_pagination_allowed_per_page(
            $requestedPer !== null && $requestedPer !== '' ? (int) $requestedPer : null,
            $perPageAllowed
        );
        $pageReq = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;

        $where = [];
        $params = [];

        $q = trim((string) ($_GET['q'] ?? ''));
        if ($q !== '') {
            $where[] = '(g.nombre LIKE :q OR g.slug LIKE :q)';
            $params[':q'] = '%' . $q . '%';
        }

        $estadoFiltro = trim((string) ($_GET['estado'] ?? ''));
        if ($estadoFiltro === 'activo' || $estadoFiltro === 'inactivo') {
            $where[] = 'g.estado = :estado';
            $params[':estado'] = $estadoFiltro;
        }

        $whereSql = $where !== [] ? ' WHERE ' . implode(' AND ', $where) : '';

        $stmtCount = $pdo->prepare('SELECT COUNT(*) FROM directorio_rubro_grupo g' . $whereSql);
        $stmtCount->execute($params);
        $totalItems = (int) $stmtCount->fetchColumn();
        $meta = admin_pagination_meta($pageReq, $perPage, $totalItems);

        $sql = 'SELECT g.id_grupo, g.nombre, g.slug, g.icono, g.orden, g.estado, g.mostrar_portada,
                       COALESCE(rc.total_rubros, 0) AS total_rubros
                FROM directorio_rubro_grupo g
                LEFT JOIN (
                    SELECT id_grupo, COUNT(*) AS total_rubros
                    FROM directorio_rubro
                    GROUP BY id_grupo
                ) rc ON rc.id_grupo = g.id_grupo'
            . $whereSql
            . " ORDER BY $orderColSql $sortDir"
            . ' LIMIT ' . (int) $meta['per_page'] . ' OFFSET ' . (int) $meta['offset'];

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $grupos = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            'ok' => true,
            'grupos' => $grupos,
            'total_items' => $meta['total_items'],
            'per_page' => $meta['per_page'],
            'page' => $meta['page'],
            'total_pages' => $meta['total_pages'],
            'pages' => $meta['total_pages'],
            'current' => $meta['page'],
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($method === 'GET' && $action === 'grupo_options') {
        $items = $pdo->query(
            "SELECT id_grupo, nombre FROM directorio_rubro_grupo
             WHERE estado = 'activo' ORDER BY orden ASC, nombre ASC"
        )->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode(['ok' => true, 'items' => $items], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($method === 'POST' && $action === 'grupo_save') {
        $id = rubro_post_int('id_grupo', 0);
        $nombre = rubro_post_str('nombre', '') ?? '';
        if ($nombre === '') {
            echo json_encode(['ok' => false, 'msg' => 'El nombre es obligatorio'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $slugInput = rubro_post_str('slug', '') ?? '';
        $orden = rubro_post_int('orden', 0);
        $estado = ($_POST['estado'] ?? '') === 'inactivo' ? 'inactivo' : 'activo';
        $mostrarPortada = !empty($_POST['mostrar_portada']) ? 1 : 0;
        $icono = rubro_normalizar_icono(rubro_post_str('icono', 'fa-layer-group'));

        if ($id > 0) {
            $stmtExist = $pdo->prepare('SELECT slug FROM directorio_rubro_grupo WHERE id_grupo = ? LIMIT 1');
            $stmtExist->execute([$id]);
            $slugActual = (string) ($stmtExist->fetchColumn() ?: '');
            if ($slugActual === '') {
                throw new Exception('Grupo no encontrado');
            }
            $slugBase = $slugInput !== '' ? $slugInput : ($slugActual !== '' ? $slugActual : $nombre);
            $slug = directorio_grupo_slug_unico($pdo, $slugBase, $id);

            $pdo->prepare(
                'UPDATE directorio_rubro_grupo SET nombre = ?, slug = ?, icono = ?, orden = ?, estado = ?, mostrar_portada = ? WHERE id_grupo = ?'
            )->execute([$nombre, $slug, $icono, $orden, $estado, $mostrarPortada, $id]);
        } else {
            $slug = directorio_grupo_slug_unico($pdo, $slugInput !== '' ? $slugInput : $nombre, null);
            $pdo->prepare(
                'INSERT INTO directorio_rubro_grupo (nombre, slug, icono, orden, estado, mostrar_portada) VALUES (?, ?, ?, ?, ?, ?)'
            )->execute([$nombre, $slug, $icono, $orden, $estado, $mostrarPortada]);
        }

        directorio_grupos_rubros_invalidar_cache();
        echo json_encode(['ok' => true, 'msg' => 'Grupo guardado correctamente.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($method === 'POST' && $action === 'grupo_delete') {
        $id = rubro_post_int('id_grupo', 0);
        if ($id <= 0) {
            echo json_encode(['ok' => false, 'msg' => 'ID inválido'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $stmt = $pdo->prepare('SELECT nombre, slug FROM directorio_rubro_grupo WHERE id_grupo = ? LIMIT 1');
        $stmt->execute([$id]);
        $grupoRow = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$grupoRow) {
            echo json_encode(['ok' => false, 'msg' => 'Grupo no encontrado'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        if (($grupoRow['slug'] ?? '') === 'otros') {
            echo json_encode(['ok' => false, 'msg' => 'El grupo «Otros» no se puede desactivar.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $stUso = $pdo->prepare('SELECT COUNT(*) FROM directorio_rubro WHERE id_grupo = ?');
        $stUso->execute([$id]);
        $enUso = (int) $stUso->fetchColumn() > 0;

        $idOtros = directorio_grupo_rubro_id_otros($pdo);
        if ($enUso && $idOtros > 0) {
            $pdo->prepare('UPDATE directorio_rubro SET id_grupo = ? WHERE id_grupo = ?')->execute([$idOtros, $id]);
        }

        $pdo->prepare("UPDATE directorio_rubro_grupo SET estado = 'inactivo' WHERE id_grupo = ?")->execute([$id]);

        directorio_grupos_rubros_invalidar_cache();
        $msg = $enUso
            ? 'Grupo desactivado. Los rubros asignados se movieron a «Otros».'
            : 'Grupo desactivado correctamente.';

        echo json_encode(['ok' => true, 'msg' => $msg], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($method === 'GET' && $action === 'list') {
        $sortCol = $_GET['sort'] ?? 'orden';
        $sortDir = strtoupper((string) ($_GET['dir'] ?? 'ASC'));

        $allowedSorts = [
            'id_rubro' => 'r.id_rubro',
            'nombre' => 'r.nombre',
            'slug' => 'r.slug',
            'icono' => 'r.icono',
            'orden' => 'r.orden',
            'estado' => 'r.estado',
            'grupo_nombre' => 'g.nombre',
            'total_afiliados' => 'total_afiliados',
        ];
        if (!array_key_exists($sortCol, $allowedSorts)) {
            $sortCol = 'orden';
        }
        $orderColSql = $allowedSorts[$sortCol];
        if ($sortDir !== 'ASC' && $sortDir !== 'DESC') {
            $sortDir = 'ASC';
        }

        $perPageAllowed = [15, 25, 50, 100];
        $requestedPer = $_GET['per_page'] ?? $_GET['limit'] ?? null;
        $perPage = admin_pagination_allowed_per_page(
            $requestedPer !== null && $requestedPer !== '' ? (int) $requestedPer : null,
            $perPageAllowed
        );
        $pageReq = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;

        $where = [];
        $params = [];

        $q = trim((string) ($_GET['q'] ?? ''));
        if ($q !== '') {
            $where[] = '(r.nombre LIKE :q OR r.slug LIKE :q)';
            $params[':q'] = '%' . $q . '%';
        }

        $estadoFiltro = trim((string) ($_GET['estado'] ?? ''));
        if ($estadoFiltro === 'activo' || $estadoFiltro === 'inactivo') {
            $where[] = 'r.estado = :estado';
            $params[':estado'] = $estadoFiltro;
        }

        $whereSql = $where !== [] ? ' WHERE ' . implode(' AND ', $where) : '';

        $stmtCount = $pdo->prepare('SELECT COUNT(*) FROM directorio_rubro r LEFT JOIN directorio_rubro_grupo g ON g.id_grupo = r.id_grupo' . $whereSql);
        $stmtCount->execute($params);
        $totalItems = (int) $stmtCount->fetchColumn();
        $meta = admin_pagination_meta($pageReq, $perPage, $totalItems);

        $sql = 'SELECT r.id_rubro, r.nombre, r.slug, r.icono, r.orden, r.estado, r.id_grupo,
                       g.nombre AS grupo_nombre,
                       COALESCE(ac.total_afiliados, 0) AS total_afiliados
                FROM directorio_rubro r
                LEFT JOIN directorio_rubro_grupo g ON g.id_grupo = r.id_grupo
                LEFT JOIN (
                    SELECT id_rubro, COUNT(*) AS total_afiliados
                    FROM directorio_afiliados
                    GROUP BY id_rubro
                ) ac ON ac.id_rubro = r.id_rubro'
            . $whereSql
            . " ORDER BY $orderColSql $sortDir"
            . ' LIMIT ' . (int) $meta['per_page'] . ' OFFSET ' . (int) $meta['offset'];

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rubros = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            'ok' => true,
            'rubros' => $rubros,
            'total_items' => $meta['total_items'],
            'per_page' => $meta['per_page'],
            'page' => $meta['page'],
            'total_pages' => $meta['total_pages'],
            'pages' => $meta['total_pages'],
            'current' => $meta['page'],
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($method === 'POST' && $action === 'save') {
        $id = rubro_post_int('id_rubro', 0);
        $nombre = rubro_post_str('nombre', '') ?? '';
        if ($nombre === '') {
            echo json_encode(['ok' => false, 'msg' => 'El nombre es obligatorio'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $slugInput = rubro_post_str('slug', '') ?? '';
        $orden = rubro_post_int('orden', 0);
        $estado = ($_POST['estado'] ?? '') === 'inactivo' ? 'inactivo' : 'activo';
        $icono = rubro_normalizar_icono(rubro_post_str('icono', 'fa-store'));
        $idGrupo = rubro_post_int('id_grupo', 0);
        if ($idGrupo <= 0) {
            $idGrupo = directorio_grupo_rubro_id_otros($pdo);
        }
        if ($idGrupo <= 0) {
            echo json_encode(['ok' => false, 'msg' => 'Seleccione un grupo válido'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        if ($id > 0) {
            $stmtExist = $pdo->prepare('SELECT slug FROM directorio_rubro WHERE id_rubro = ? LIMIT 1');
            $stmtExist->execute([$id]);
            $slugActual = (string) ($stmtExist->fetchColumn() ?: '');
            if ($slugActual === '') {
                throw new Exception('Rubro no encontrado');
            }
            $slugBase = $slugInput !== '' ? $slugInput : ($slugActual !== '' ? $slugActual : $nombre);
            $slug = rubro_slug_unico($pdo, $slugBase, $id);

            $pdo->prepare(
                'UPDATE directorio_rubro SET nombre = ?, slug = ?, icono = ?, orden = ?, estado = ?, id_grupo = ?, mostrar_portada = 0 WHERE id_rubro = ?'
            )->execute([$nombre, $slug, $icono, $orden, $estado, $idGrupo, $id]);

            directorio_grupos_rubros_invalidar_cache();
            echo json_encode(['ok' => true, 'msg' => 'Rubro actualizado correctamente.'], JSON_UNESCAPED_UNICODE);
        } else {
            $slug = rubro_slug_unico($pdo, $slugInput !== '' ? $slugInput : $nombre, null);
            $pdo->prepare(
                'INSERT INTO directorio_rubro (nombre, slug, icono, orden, estado, id_grupo, mostrar_portada) VALUES (?, ?, ?, ?, ?, ?, 0)'
            )->execute([$nombre, $slug, $icono, $orden, $estado, $idGrupo]);

            directorio_grupos_rubros_invalidar_cache();
            echo json_encode(['ok' => true, 'msg' => 'Rubro registrado correctamente.'], JSON_UNESCAPED_UNICODE);
        }
        exit;
    }

    if ($method === 'POST' && $action === 'delete') {
        $id = rubro_post_int('id_rubro', 0);
        if ($id <= 0) {
            echo json_encode(['ok' => false, 'msg' => 'ID inválido'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $stmt = $pdo->prepare('SELECT nombre FROM directorio_rubro WHERE id_rubro = ? LIMIT 1');
        $stmt->execute([$id]);
        if (!$stmt->fetchColumn()) {
            echo json_encode(['ok' => false, 'msg' => 'Rubro no encontrado'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $stUso = $pdo->prepare('SELECT COUNT(*) FROM directorio_afiliados WHERE id_rubro = ?');
        $stUso->execute([$id]);
        $enUso = (int) $stUso->fetchColumn() > 0;

        $pdo->prepare("UPDATE directorio_rubro SET estado = 'inactivo' WHERE id_rubro = ?")->execute([$id]);

        directorio_grupos_rubros_invalidar_cache();
        $msg = $enUso
            ? 'Rubro desactivado. Hay afiliados asignados; no se puede eliminar permanentemente.'
            : 'Rubro desactivado correctamente.';

        echo json_encode(['ok' => true, 'msg' => $msg], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($method === 'POST' && $action === 'grupo_move_orden') {
        $idGrupo = rubro_post_int('id_grupo', 0);
        $direction = strtolower(trim((string) ($_POST['direction'] ?? '')));
        $q = trim((string) ($_POST['q'] ?? ''));
        $estadoFiltro = trim((string) ($_POST['estado'] ?? ''));

        if ($idGrupo <= 0 || !in_array($direction, ['up', 'down'], true)) {
            echo json_encode(['ok' => false, 'msg' => 'Solicitud de orden inválida.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $where = [];
        $params = [];
        if ($q !== '') {
            $where[] = '(g.nombre LIKE :q OR g.slug LIKE :q)';
            $params[':q'] = '%' . $q . '%';
        }
        if ($estadoFiltro === 'activo' || $estadoFiltro === 'inactivo') {
            $where[] = 'g.estado = :estado';
            $params[':estado'] = $estadoFiltro;
        }
        $whereSql = $where !== [] ? ' WHERE ' . implode(' AND ', $where) : '';

        $stmtList = $pdo->prepare(
            'SELECT g.id_grupo, g.orden FROM directorio_rubro_grupo g' . $whereSql . ' ORDER BY g.orden ASC, g.id_grupo ASC'
        );
        $stmtList->execute($params);
        $rows = $stmtList->fetchAll(PDO::FETCH_ASSOC);

        $index = null;
        foreach ($rows as $i => $row) {
            if ((int) $row['id_grupo'] === $idGrupo) {
                $index = $i;
                break;
            }
        }
        if ($index === null) {
            echo json_encode(['ok' => false, 'msg' => 'Grupo no encontrado en el listado actual.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $swapIndex = $direction === 'up' ? $index - 1 : $index + 1;
        if ($swapIndex < 0 || $swapIndex >= count($rows)) {
            echo json_encode(['ok' => false, 'msg' => 'No se puede mover más en esa dirección.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $current = $rows[$index];
        $neighbor = $rows[$swapIndex];
        $pdo->beginTransaction();
        $stmtSwap = $pdo->prepare('UPDATE directorio_rubro_grupo SET orden = ? WHERE id_grupo = ?');
        $stmtSwap->execute([(int) $neighbor['orden'], (int) $current['id_grupo']]);
        $stmtSwap->execute([(int) $current['orden'], (int) $neighbor['id_grupo']]);
        $pdo->commit();

        directorio_grupos_rubros_invalidar_cache();
        echo json_encode(['ok' => true, 'msg' => 'Orden actualizado.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($method === 'POST' && $action === 'move_orden') {
        $idRubro = rubro_post_int('id_rubro', 0);
        $direction = strtolower(trim((string) ($_POST['direction'] ?? '')));
        $q = trim((string) ($_POST['q'] ?? ''));
        $estadoFiltro = trim((string) ($_POST['estado'] ?? ''));

        if ($idRubro <= 0 || !in_array($direction, ['up', 'down'], true)) {
            echo json_encode(['ok' => false, 'msg' => 'Solicitud de orden inválida.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $where = [];
        $params = [];
        if ($q !== '') {
            $where[] = '(r.nombre LIKE :q OR r.slug LIKE :q)';
            $params[':q'] = '%' . $q . '%';
        }
        if ($estadoFiltro === 'activo' || $estadoFiltro === 'inactivo') {
            $where[] = 'r.estado = :estado';
            $params[':estado'] = $estadoFiltro;
        }
        $whereSql = $where !== [] ? ' WHERE ' . implode(' AND ', $where) : '';

        $stmtList = $pdo->prepare(
            'SELECT r.id_rubro, r.orden FROM directorio_rubro r' . $whereSql . ' ORDER BY r.orden ASC, r.id_rubro ASC'
        );
        $stmtList->execute($params);
        $rows = $stmtList->fetchAll(PDO::FETCH_ASSOC);

        $index = null;
        foreach ($rows as $i => $row) {
            if ((int) $row['id_rubro'] === $idRubro) {
                $index = $i;
                break;
            }
        }
        if ($index === null) {
            echo json_encode(['ok' => false, 'msg' => 'Rubro no encontrado en el listado actual.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $swapIndex = $direction === 'up' ? $index - 1 : $index + 1;
        if ($swapIndex < 0 || $swapIndex >= count($rows)) {
            echo json_encode(['ok' => false, 'msg' => 'No se puede mover más en esa dirección.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $current = $rows[$index];
        $neighbor = $rows[$swapIndex];
        $pdo->beginTransaction();
        $stmtSwap = $pdo->prepare('UPDATE directorio_rubro SET orden = ? WHERE id_rubro = ?');
        $stmtSwap->execute([(int) $neighbor['orden'], (int) $current['id_rubro']]);
        $stmtSwap->execute([(int) $current['orden'], (int) $neighbor['id_rubro']]);
        $pdo->commit();

        directorio_grupos_rubros_invalidar_cache();
        echo json_encode(['ok' => true, 'msg' => 'Orden actualizado.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    http_response_code(400);
    echo json_encode(['ok' => false, 'msg' => 'Acción no válida'], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Error: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
