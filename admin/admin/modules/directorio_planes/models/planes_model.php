<?php
declare(strict_types=1);
require_once __DIR__ . '/../../../includes/api_bootstrap.php';
require_once __DIR__ . '/../../../../includes/directorio_plan_helper.php';
require_once __DIR__ . '/../../../includes/pagination_helper.php';
admin_api_bootstrap(['auth' => 'admin']);

$pdo = $GLOBALS['pdo'];
$action = $_GET['action'] ?? $_POST['action'] ?? 'listar';

function planes_post_str(string $key, ?string $default = null): ?string
{
    if (!array_key_exists($key, $_POST)) {
        return $default;
    }
    $v = trim((string) $_POST[$key]);
    return $v === '' ? $default : $v;
}

function planes_post_int(string $key, int $default = 0): int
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

function planes_slugify(string $text): string
{
    $text = mb_strtolower($text, 'UTF-8');
    $text = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text) ?: $text;
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    return trim($text, '-');
}

try {
    if ($action === 'listar') {
        $sortCol = (string) ($_GET['sort'] ?? 'orden');
        $sortDir = strtoupper((string) ($_GET['dir'] ?? 'ASC'));
        $allowedSorts = [
            'id_plan' => 'id_plan',
            'nombre' => 'nombre',
            'slug' => 'slug',
            'precio_mensual' => 'precio_mensual',
            'precio_trimestral' => 'precio_trimestral',
            'precio_anual' => 'precio_anual',
            'orden' => 'orden',
            'estado' => 'estado',
        ];
        if (!array_key_exists($sortCol, $allowedSorts)) {
            $sortCol = 'orden';
        }
        $orderColSql = $allowedSorts[$sortCol];
        if ($sortDir !== 'ASC' && $sortDir !== 'DESC') {
            $sortDir = 'ASC';
        }

        $per = admin_pagination_allowed_per_page(isset($_GET['per_page']) ? (int) $_GET['per_page'] : null);
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $estadoFiltro = trim((string) ($_GET['estado'] ?? ''));

        $where = [];
        $params = [];
        if ($estadoFiltro === 'activo' || $estadoFiltro === 'inactivo') {
            $where[] = 'estado = ?';
            $params[] = $estadoFiltro;
        }
        $whereSql = $where !== [] ? ' WHERE ' . implode(' AND ', $where) : '';

        $stCount = $pdo->prepare('SELECT COUNT(*) FROM directorio_plan' . $whereSql);
        $stCount->execute($params);
        $total = (int) $stCount->fetchColumn();
        $meta = admin_pagination_meta($page, $per, $total);

        $sql = 'SELECT * FROM directorio_plan' . $whereSql
            . ' ORDER BY ' . $orderColSql . ' ' . $sortDir . ', id_plan ASC LIMIT '
            . (int) $meta['per_page'] . ' OFFSET ' . (int) $meta['offset'];
        $st = $pdo->prepare($sql);
        $st->execute($params);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as &$row) {
            $feats = directorio_plan_caracteristicas($row);
            $row['caracteristicas'] = $feats;
            $row['caracteristicas_activas'] = count(array_filter($feats));
            $row['caracteristicas_total'] = count($feats);
        }
        unset($row);
        echo json_encode(['ok' => true, 'data' => $rows, 'pagination' => $meta], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'obtener') {
        $id = (int) ($_GET['id'] ?? 0);
        $st = $pdo->prepare('SELECT * FROM directorio_plan WHERE id_plan = ? LIMIT 1');
        $st->execute([$id]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            admin_api_deny(404, 'Plan no encontrado');
        }
        $row['caracteristicas'] = directorio_plan_caracteristicas($row);
        echo json_encode(['ok' => true, 'data' => $row], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'guardar') {
        $id = planes_post_int('id_plan', 0);
        $nombre = planes_post_str('nombre', '') ?? '';
        if ($nombre === '') {
            throw new Exception('Nombre requerido');
        }
        $slug = planes_post_str('slug', '') ?? '';
        if ($slug === '') {
            $slug = planes_slugify($nombre);
        }
        if ($slug === '') {
            throw new Exception('Slug inválido');
        }

        $caracteristicasInput = $_POST['caracteristicas'] ?? [];
        if (!is_array($caracteristicasInput)) {
            $caracteristicasInput = [];
        }
        $caracteristicasRaw = [];
        foreach (array_keys(directorio_plan_caracteristicas_catalogo()) as $featKey) {
            $caracteristicasRaw[$featKey] = !empty($caracteristicasInput[$featKey]);
        }
        $caracteristicas = directorio_plan_caracteristicas_sanitizar($caracteristicasRaw);
        $caracteristicasJson = directorio_plan_caracteristicas_to_json($caracteristicas);

        $stSlug = $pdo->prepare('SELECT id_plan FROM directorio_plan WHERE slug = ? AND id_plan <> ? LIMIT 1');
        $stSlug->execute([$slug, $id]);
        if ($stSlug->fetchColumn()) {
            throw new Exception('El slug ya está en uso');
        }

        $maxFotos = max(0, planes_post_int('max_fotos', 3));
        if (!empty($caracteristicas['galeria'])) {
            if ($maxFotos < 1) {
                throw new Exception('Indique el límite de fotos en galería (mínimo 1)');
            }
        } else {
            $maxFotos = 0;
        }

        $fields = [
            $nombre,
            $slug,
            (float) ($_POST['precio_mensual'] ?? 0),
            (float) ($_POST['precio_trimestral'] ?? 0),
            (float) ($_POST['precio_anual'] ?? 0),
            planes_post_int('destacado', 0),
            planes_post_int('banner', 0),
            planes_post_int('verificado', 0),
            $maxFotos,
            planes_post_int('orden', 0),
            planes_post_str('estado', 'activo') ?? 'activo',
            $caracteristicasJson,
        ];

        if ($id > 0) {
            $fields[] = $id;
            $st = $pdo->prepare(
                'UPDATE directorio_plan SET nombre=?,slug=?,precio_mensual=?,precio_trimestral=?,precio_anual=?,destacado=?,banner=?,verificado=?,max_fotos=?,orden=?,estado=?,caracteristicas_json=? WHERE id_plan=?'
            );
            $st->execute($fields);
            if ($st->rowCount() === 0) {
                $stCheck = $pdo->prepare('SELECT id_plan FROM directorio_plan WHERE id_plan = ? LIMIT 1');
                $stCheck->execute([$id]);
                if (!$stCheck->fetchColumn()) {
                    throw new Exception('Plan no encontrado');
                }
            }
        } else {
            $pdo->prepare(
                'INSERT INTO directorio_plan (nombre,slug,precio_mensual,precio_trimestral,precio_anual,destacado,banner,verificado,max_fotos,orden,estado,caracteristicas_json) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)'
            )->execute($fields);
        }
        echo json_encode(['ok' => true, 'msg' => 'Plan guardado correctamente'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'move_orden') {
        $idPlan = (int) ($_POST['id_plan'] ?? 0);
        $direction = strtolower(trim((string) ($_POST['direction'] ?? '')));
        $estadoFiltro = trim((string) ($_POST['estado'] ?? ''));

        if ($idPlan <= 0 || !in_array($direction, ['up', 'down'], true)) {
            throw new Exception('Solicitud de orden inválida.');
        }

        $where = [];
        $params = [];
        if ($estadoFiltro === 'activo' || $estadoFiltro === 'inactivo') {
            $where[] = 'estado = ?';
            $params[] = $estadoFiltro;
        }
        $whereSql = $where !== [] ? ' WHERE ' . implode(' AND ', $where) : '';

        $stList = $pdo->prepare(
            'SELECT id_plan, orden FROM directorio_plan' . $whereSql . ' ORDER BY orden ASC, id_plan ASC'
        );
        $stList->execute($params);
        $rows = $stList->fetchAll(PDO::FETCH_ASSOC);

        $index = null;
        foreach ($rows as $i => $row) {
            if ((int) $row['id_plan'] === $idPlan) {
                $index = $i;
                break;
            }
        }
        if ($index === null) {
            throw new Exception('Plan no encontrado en el listado actual.');
        }

        $swapIndex = $direction === 'up' ? $index - 1 : $index + 1;
        if ($swapIndex < 0 || $swapIndex >= count($rows)) {
            echo json_encode(['ok' => false, 'msg' => 'No se puede mover más en esa dirección.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $current = $rows[$index];
        $neighbor = $rows[$swapIndex];
        $pdo->beginTransaction();
        $stSwap = $pdo->prepare('UPDATE directorio_plan SET orden = ? WHERE id_plan = ?');
        $stSwap->execute([(int) $neighbor['orden'], (int) $current['id_plan']]);
        $stSwap->execute([(int) $current['orden'], (int) $neighbor['id_plan']]);
        $pdo->commit();

        echo json_encode(['ok' => true, 'msg' => 'Orden actualizado.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'eliminar') {
        $id = (int) ($_POST['id_plan'] ?? 0);
        if ($id <= 0) {
            throw new Exception('ID de plan inválido');
        }
        $st = $pdo->prepare('SELECT nombre FROM directorio_plan WHERE id_plan = ? LIMIT 1');
        $st->execute([$id]);
        if (!$st->fetchColumn()) {
            throw new Exception('Plan no encontrado');
        }

        $stUso = $pdo->prepare('SELECT COUNT(*) FROM directorio_afiliados WHERE id_plan = ?');
        $stUso->execute([$id]);
        if ((int) $stUso->fetchColumn() > 0) {
            throw new Exception('No se puede eliminar: hay afiliados asignados a este plan');
        }

        $stSub = $pdo->prepare('SELECT COUNT(*) FROM directorio_suscripcion WHERE id_plan = ?');
        $stSub->execute([$id]);
        if ((int) $stSub->fetchColumn() > 0) {
            throw new Exception('No se puede eliminar: hay suscripciones vinculadas a este plan');
        }

        $pdo->prepare('DELETE FROM directorio_plan WHERE id_plan = ?')->execute([$id]);
        echo json_encode(['ok' => true, 'msg' => 'Plan eliminado correctamente'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    admin_api_deny(400, 'Acción no válida');
} catch (Throwable $e) {
    admin_api_deny(400, $e->getMessage());
}
