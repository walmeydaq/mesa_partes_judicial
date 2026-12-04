<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../includes/api_bootstrap.php';
admin_api_bootstrap(['auth' => 'admin']);
require_once __DIR__ . '/../../../includes/pagination_helper.php';
require_once __DIR__ . '/../../../../includes/alerta_ciudadana_helper.php';
require_once __DIR__ . '/../../../../includes/security_helper.php';

$pdo = $GLOBALS['pdo'];
$action = $_GET['action'] ?? $_POST['action'] ?? 'listar';

function ac_post_int(string $key, int $default = 0): int
{
    if (!array_key_exists($key, $_POST)) {
        return $default;
    }
    $v = trim((string) $_POST[$key]);
    return $v === '' ? $default : (int) $v;
}

function ac_post_str(string $key, ?string $default = null): ?string
{
    if (!array_key_exists($key, $_POST)) {
        return $default;
    }
    $v = trim((string) $_POST[$key]);
    return $v === '' ? $default : $v;
}

try {
    switch ($action) {
        case 'listar':
            alerta_ciudadana_cerrar_vencidas($pdo);

            $page = max(1, ac_post_int('page', (int) ($_GET['page'] ?? 1)));
            $perPage = admin_pagination_allowed_per_page((int) ($_GET['per_page'] ?? $_POST['per_page'] ?? 15));
            $q = trim((string) ($_GET['q'] ?? $_POST['q'] ?? ''));
            $estado = trim((string) ($_GET['estado'] ?? $_POST['estado'] ?? ''));
            $tipo = trim((string) ($_GET['tipo'] ?? $_POST['tipo'] ?? ''));

            $where = ['1=1'];
            $params = [];
            if ($q !== '') {
                $where[] = '(a.descripcion LIKE :q OR a.direccion_referencia LIKE :q OR u.nombres LIKE :q OR u.apellidos LIKE :q)';
                $params[':q'] = '%' . $q . '%';
            }
            if ($estado !== '' && in_array($estado, ['pendiente', 'publicado', 'rechazado', 'cerrado'], true)) {
                $where[] = 'a.estado = :estado';
                $params[':estado'] = $estado;
            }
            if ($tipo !== '' && alerta_ciudadana_tipo_es_valido($tipo)) {
                $where[] = 'a.tipo = :tipo';
                $params[':tipo'] = $tipo;
            }
            $whereSql = ' WHERE ' . implode(' AND ', $where);

            $stCount = $pdo->prepare(
                'SELECT COUNT(*) FROM alerta_ciudadana a
                 INNER JOIN usuario u ON u.id_usuario = a.id_usuario' . $whereSql
            );
            foreach ($params as $k => $v) {
                $stCount->bindValue($k, $v);
            }
            $stCount->execute();
            $total = (int) $stCount->fetchColumn();
            $meta = admin_pagination_meta($page, $perPage, $total);

            $sortCol = (string) ($_GET['sort'] ?? $_POST['sort'] ?? 'fecha_registro');
            $sortDir = strtoupper((string) ($_GET['dir'] ?? $_POST['dir'] ?? 'DESC'));
            $allowedSorts = [
                'id_alerta' => 'a.id_alerta',
                'tipo' => 'a.tipo',
                'estado' => 'a.estado',
                'fecha_registro' => 'a.fecha_registro',
                'fecha_publicacion' => 'a.fecha_publicacion',
            ];
            if (!array_key_exists($sortCol, $allowedSorts)) {
                $sortCol = 'fecha_registro';
            }
            $orderColSql = $allowedSorts[$sortCol];
            $sortDir = ($sortDir === 'ASC') ? 'ASC' : 'DESC';

            $sql = 'SELECT a.*, u.nombres, u.apellidos, u.email
                    FROM alerta_ciudadana a
                    INNER JOIN usuario u ON u.id_usuario = a.id_usuario'
                . $whereSql
                . ' ORDER BY ' . $orderColSql . ' ' . $sortDir
                . ' LIMIT ' . (int) $meta['per_page'] . ' OFFSET ' . (int) $meta['offset'];

            $st = $pdo->prepare($sql);
            foreach ($params as $k => $v) {
                $st->bindValue($k, $v);
            }
            $st->execute();
            $rawRows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
            $ids = array_map(static fn(array $row): int => (int) ($row['id_alerta'] ?? 0), $rawRows);
            $imagenesLote = alerta_ciudadana_imagenes_por_alertas($pdo, $ids);
            $rows = [];
            foreach ($rawRows as $row) {
                $id = (int) ($row['id_alerta'] ?? 0);
                $item = alerta_ciudadana_fila_publica($row, $imagenesLote[$id] ?? null);
                $item['usuario_nombre'] = trim((string) ($row['nombres'] ?? '') . ' ' . (string) ($row['apellidos'] ?? ''));
                $item['usuario_email'] = (string) ($row['email'] ?? '');
                $item['es_anonimo'] = alerta_ciudadana_parse_anonimo($row['es_anonimo'] ?? 0) === 1;
                $item['motivo_rechazo'] = (string) ($row['motivo_rechazo'] ?? '');
                $item['fecha_registro'] = (string) ($row['fecha_registro'] ?? '');
                $item['fecha_registro_fmt'] = $item['fecha_registro'] !== ''
                    ? date('d/m/Y H:i', strtotime($item['fecha_registro']))
                    : '';
                $rows[] = $item;
            }

            echo json_encode(['ok' => true, 'data' => $rows, 'pagination' => $meta], JSON_UNESCAPED_UNICODE);
            exit;

        case 'obtener_config':
            echo json_encode([
                'ok' => true,
                'data' => ['dias_vigencia' => alerta_ciudadana_dias_vigencia($pdo)],
            ], JSON_UNESCAPED_UNICODE);
            exit;

        case 'guardar_config':
            if (!security_csrf_validate($_POST['csrf_token'] ?? '')) {
                admin_api_deny(403, 'Token CSRF inválido');
            }
            $dias = max(0, min(365, ac_post_int('dias_vigencia', 30)));
            $st = $pdo->prepare('UPDATE configuracion SET alerta_ciudadana_dias_vigencia = ? LIMIT 1');
            $st->execute([$dias]);
            echo json_encode(['ok' => true, 'msg' => 'Configuración guardada'], JSON_UNESCAPED_UNICODE);
            exit;

        case 'aprobar':
            if (!security_csrf_validate($_POST['csrf_token'] ?? '')) {
                admin_api_deny(403, 'Token CSRF inválido');
            }
            $id = ac_post_int('id_alerta', (int) ($_GET['id_alerta'] ?? 0));
            if ($id <= 0) {
                admin_api_deny(400, 'ID inválido');
            }
            $st = $pdo->prepare("SELECT id_alerta, estado, tipo, descripcion, slug FROM alerta_ciudadana WHERE id_alerta = ? LIMIT 1");
            $st->execute([$id]);
            $row = $st->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                admin_api_deny(404, 'Alerta no encontrada');
            }
            if ((string) $row['estado'] !== 'pendiente') {
                admin_api_deny(400, 'Solo se pueden aprobar alertas pendientes');
            }
            $now = date('Y-m-d H:i:s');
            $venc = alerta_ciudadana_calcular_vencimiento($pdo, $now);
            $stUp = $pdo->prepare(
                "UPDATE alerta_ciudadana
                 SET estado = 'publicado', fecha_publicacion = ?, fecha_vencimiento = ?, motivo_rechazo = NULL
                 WHERE id_alerta = ?"
            );
            $stUp->execute([$now, $venc, $id]);
            if (trim((string) ($row['slug'] ?? '')) === '') {
                alerta_ciudadana_asignar_slug(
                    $pdo,
                    $id,
                    (string) ($row['tipo'] ?? ''),
                    (string) ($row['descripcion'] ?? '')
                );
            }
            alerta_ciudadana_invalidar_cache();
            echo json_encode(['ok' => true, 'msg' => 'Alerta publicada'], JSON_UNESCAPED_UNICODE);
            exit;

        case 'rechazar':
            if (!security_csrf_validate($_POST['csrf_token'] ?? '')) {
                admin_api_deny(403, 'Token CSRF inválido');
            }
            $id = ac_post_int('id_alerta', (int) ($_GET['id_alerta'] ?? 0));
            $motivo = ac_post_str('motivo_rechazo', '') ?? '';
            if ($id <= 0) {
                admin_api_deny(400, 'ID inválido');
            }
            $st = $pdo->prepare("SELECT estado FROM alerta_ciudadana WHERE id_alerta = ? LIMIT 1");
            $st->execute([$id]);
            $estado = (string) ($st->fetchColumn() ?: '');
            if ($estado !== 'pendiente') {
                admin_api_deny(400, 'Solo se pueden rechazar alertas pendientes');
            }
            $stUp = $pdo->prepare(
                "UPDATE alerta_ciudadana SET estado = 'rechazado', motivo_rechazo = ? WHERE id_alerta = ?"
            );
            $stUp->execute([$motivo !== '' ? mb_substr($motivo, 0, 255) : null, $id]);
            alerta_ciudadana_invalidar_cache();
            echo json_encode(['ok' => true, 'msg' => 'Alerta rechazada'], JSON_UNESCAPED_UNICODE);
            exit;

        case 'cerrar':
            if (!security_csrf_validate($_POST['csrf_token'] ?? '')) {
                admin_api_deny(403, 'Token CSRF inválido');
            }
            $id = ac_post_int('id_alerta', (int) ($_GET['id_alerta'] ?? 0));
            if ($id <= 0) {
                admin_api_deny(400, 'ID inválido');
            }
            $st = $pdo->prepare("SELECT estado FROM alerta_ciudadana WHERE id_alerta = ? LIMIT 1");
            $st->execute([$id]);
            $estado = (string) ($st->fetchColumn() ?: '');
            if ($estado !== 'publicado') {
                admin_api_deny(400, 'Solo se pueden cerrar alertas publicadas');
            }
            $stUp = $pdo->prepare(
                "UPDATE alerta_ciudadana SET estado = 'cerrado', fecha_cierre = NOW() WHERE id_alerta = ?"
            );
            $stUp->execute([$id]);
            alerta_ciudadana_invalidar_cache();
            echo json_encode(['ok' => true, 'msg' => 'Alerta cerrada'], JSON_UNESCAPED_UNICODE);
            exit;

        case 'listar_tipos':
            if (!alerta_ciudadana_tipos_tabla_existe($pdo)) {
                alerta_ciudadana_tipos_seed($pdo);
            }
            $rows = $pdo->query(
                'SELECT id_tipo, slug, label, icon, color, orden, estado
                 FROM alerta_ciudadana_tipo
                 ORDER BY orden ASC, id_tipo ASC'
            )->fetchAll(PDO::FETCH_ASSOC) ?: [];
            echo json_encode(['ok' => true, 'data' => $rows], JSON_UNESCAPED_UNICODE);
            exit;

        case 'guardar_tipo':
            if (!security_csrf_validate($_POST['csrf_token'] ?? '')) {
                admin_api_deny(403, 'Token CSRF inválido');
            }
            if (!alerta_ciudadana_tipos_tabla_existe($pdo)) {
                admin_api_deny(500, 'Tabla de tipos no disponible. Ejecute la migración apply_alerta_ciudadana_tipos.php');
            }

            $idTipo = ac_post_int('id_tipo', 0);
            $label = trim((string) ($_POST['label'] ?? ''));
            $slugRaw = trim((string) ($_POST['slug'] ?? ''));
            $icon = alerta_ciudadana_normalizar_icono($_POST['icon'] ?? null);
            $color = alerta_ciudadana_normalizar_color($_POST['color'] ?? null);
            $estado = ($_POST['estado'] ?? 'activo') === 'inactivo' ? 'inactivo' : 'activo';

            if ($label === '') {
                admin_api_deny(400, 'El nombre del tipo es obligatorio');
            }
            if (mb_strlen($label) > 100) {
                admin_api_deny(400, 'El nombre no puede superar 100 caracteres');
            }

            if ($idTipo > 0) {
                $st = $pdo->prepare(
                    "UPDATE alerta_ciudadana_tipo
                     SET label = ?, icon = ?, color = ?, estado = ?
                     WHERE id_tipo = ?"
                );
                $st->execute([$label, $icon, $color, $estado, $idTipo]);
                if ($st->rowCount() === 0) {
                    $chk = $pdo->prepare('SELECT id_tipo FROM alerta_ciudadana_tipo WHERE id_tipo = ? LIMIT 1');
                    $chk->execute([$idTipo]);
                    if (!$chk->fetchColumn()) {
                        admin_api_deny(404, 'Tipo no encontrado');
                    }
                }
                $msg = 'Tipo actualizado';
            } else {
                $slug = $slugRaw !== '' ? alerta_ciudadana_slugify($slugRaw) : alerta_ciudadana_slugify($label);
                if (!preg_match('/^[a-z0-9_]{2,50}$/', $slug)) {
                    admin_api_deny(400, 'Slug inválido (use letras minúsculas, números y guión bajo)');
                }
                $dup = $pdo->prepare('SELECT id_tipo FROM alerta_ciudadana_tipo WHERE slug = ? LIMIT 1');
                $dup->execute([$slug]);
                if ($dup->fetchColumn()) {
                    admin_api_deny(400, 'Ya existe un tipo con ese slug');
                }
                $orden = (int) $pdo->query('SELECT COALESCE(MAX(orden), 0) + 1 FROM alerta_ciudadana_tipo')->fetchColumn();
                $st = $pdo->prepare(
                    'INSERT INTO alerta_ciudadana_tipo (slug, label, icon, color, orden, estado)
                     VALUES (?, ?, ?, ?, ?, ?)'
                );
                $st->execute([$slug, $label, $icon, $color, $orden, $estado]);
                $msg = 'Tipo registrado';
            }

            alerta_ciudadana_tipos_reset_cache();
            alerta_ciudadana_invalidar_cache();
            echo json_encode(['ok' => true, 'msg' => $msg], JSON_UNESCAPED_UNICODE);
            exit;

        case 'eliminar_tipo':
            if (!security_csrf_validate($_POST['csrf_token'] ?? '')) {
                admin_api_deny(403, 'Token CSRF inválido');
            }
            $idTipo = ac_post_int('id_tipo', 0);
            if ($idTipo <= 0) {
                admin_api_deny(400, 'ID inválido');
            }
            $st = $pdo->prepare('SELECT slug FROM alerta_ciudadana_tipo WHERE id_tipo = ? LIMIT 1');
            $st->execute([$idTipo]);
            $slug = (string) ($st->fetchColumn() ?: '');
            if ($slug === '') {
                admin_api_deny(404, 'Tipo no encontrado');
            }

            $stUse = $pdo->prepare('SELECT COUNT(*) FROM alerta_ciudadana WHERE tipo = ?');
            $stUse->execute([$slug]);
            $enUso = (int) $stUse->fetchColumn();

            if ($enUso > 0) {
                $pdo->prepare("UPDATE alerta_ciudadana_tipo SET estado = 'inactivo' WHERE id_tipo = ?")
                    ->execute([$idTipo]);
                $msg = 'El tipo tiene alertas asociadas; se desactivó en lugar de eliminar.';
            } else {
                $pdo->prepare('DELETE FROM alerta_ciudadana_tipo WHERE id_tipo = ?')->execute([$idTipo]);
                $ids = array_map(
                    static fn(array $row): int => (int) $row['id_tipo'],
                    $pdo->query('SELECT id_tipo FROM alerta_ciudadana_tipo ORDER BY orden ASC, id_tipo ASC')->fetchAll(PDO::FETCH_ASSOC)
                );
                $stmtOrd = $pdo->prepare('UPDATE alerta_ciudadana_tipo SET orden = ? WHERE id_tipo = ?');
                foreach ($ids as $i => $menuId) {
                    $stmtOrd->execute([$i + 1, $menuId]);
                }
                $msg = 'Tipo eliminado';
            }

            alerta_ciudadana_tipos_reset_cache();
            alerta_ciudadana_invalidar_cache();
            echo json_encode(['ok' => true, 'msg' => $msg], JSON_UNESCAPED_UNICODE);
            exit;

        case 'move_orden_tipo':
            if (!security_csrf_validate($_POST['csrf_token'] ?? '')) {
                admin_api_deny(403, 'Token CSRF inválido');
            }
            $idTipo = ac_post_int('id_tipo', 0);
            $direction = strtolower(trim((string) ($_POST['direction'] ?? '')));
            if ($idTipo <= 0 || !in_array($direction, ['up', 'down'], true)) {
                admin_api_deny(400, 'Solicitud de orden inválida');
            }

            $ids = array_map(
                static fn(array $row): int => (int) $row['id_tipo'],
                $pdo->query('SELECT id_tipo FROM alerta_ciudadana_tipo ORDER BY orden ASC, id_tipo ASC')->fetchAll(PDO::FETCH_ASSOC)
            );
            $index = array_search($idTipo, $ids, true);
            if ($index === false) {
                admin_api_deny(404, 'Tipo no encontrado');
            }
            $swapIndex = $direction === 'up' ? $index - 1 : $index + 1;
            if ($swapIndex < 0 || $swapIndex >= count($ids)) {
                echo json_encode(['ok' => false, 'msg' => 'No se puede mover más en esa dirección.'], JSON_UNESCAPED_UNICODE);
                exit;
            }

            $tmp = $ids[$index];
            $ids[$index] = $ids[$swapIndex];
            $ids[$swapIndex] = $tmp;

            $pdo->beginTransaction();
            $stmtSwap = $pdo->prepare('UPDATE alerta_ciudadana_tipo SET orden = ? WHERE id_tipo = ?');
            foreach ($ids as $i => $tipoId) {
                $stmtSwap->execute([$i + 1, $tipoId]);
            }
            $pdo->commit();

            alerta_ciudadana_tipos_reset_cache();
            alerta_ciudadana_invalidar_cache();
            echo json_encode(['ok' => true, 'msg' => 'Orden actualizado'], JSON_UNESCAPED_UNICODE);
            exit;

        default:
            admin_api_deny(400, 'Acción no válida');
    }
} catch (Throwable $e) {
    error_log('alertas_ciudadana_model: ' . $e->getMessage());
    admin_api_deny(500, 'Error del servidor');
}
