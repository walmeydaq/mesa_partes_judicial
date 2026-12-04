<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../includes/api_bootstrap.php';
admin_api_bootstrap(['auth' => 'admin']);
require_once __DIR__ . '/../../../includes/pagination_helper.php';
require_once __DIR__ . '/../../../../includes/trabaja_cv_helper.php';
require_once __DIR__ . '/../../../../includes/trabaja_con_nosotros_helper.php';

$pdo = $GLOBALS['pdo'];
$action = trim((string) ($_GET['action'] ?? $_POST['action'] ?? 'postulaciones_listar'));

function tcn_int(string $key, int $default = 0): int
{
    $v = trim((string) ($_POST[$key] ?? $_GET[$key] ?? ''));
    return $v === '' ? $default : (int) $v;
}

function tcn_fail(string $msg): void
{
    echo json_encode(['ok' => false, 'msg' => $msg], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    switch ($action) {
        case 'puestos_opciones':
            echo json_encode([
                'ok' => true,
                'data' => trabaja_puestos_listar($pdo, null),
            ], JSON_UNESCAPED_UNICODE);
            break;

        case 'puestos_listar':
            $page = max(1, tcn_int('page', 1));
            $perPage = admin_pagination_allowed_per_page((int) ($_GET['per_page'] ?? $_POST['per_page'] ?? 15));
            $q = trim((string) ($_GET['q'] ?? $_POST['q'] ?? ''));
            $estado = trim((string) ($_GET['estado'] ?? $_POST['estado'] ?? ''));
            $where = ['1=1'];
            $params = [];
            if ($q !== '') {
                $where[] = 'nombre LIKE :q';
                $params[':q'] = '%' . $q . '%';
            }
            if ($estado !== '' && in_array($estado, trabaja_puesto_estados(), true)) {
                $where[] = 'estado = :e';
                $params[':e'] = $estado;
            }
            $whereSql = ' WHERE ' . implode(' AND ', $where);
            $stc = $pdo->prepare('SELECT COUNT(*) FROM trabaja_puesto' . $whereSql);
            $stc->execute($params);
            $meta = admin_pagination_meta($page, $perPage, (int) $stc->fetchColumn());
            $st = $pdo->prepare(
                'SELECT id_puesto, nombre, slug, descripcion, estado, fecha_registro
                 FROM trabaja_puesto' . $whereSql .
                ' ORDER BY nombre ASC LIMIT ' . (int) $meta['per_page'] . ' OFFSET ' . (int) $meta['offset']
            );
            $st->execute($params);
            $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
            echo json_encode(['ok' => true, 'data' => $rows, 'pagination' => $meta], JSON_UNESCAPED_UNICODE);
            break;

        case 'puesto_obtener':
            $id = tcn_int('id_puesto');
            if ($id <= 0) {
                tcn_fail('ID inválido.');
            }
            $st = $pdo->prepare(
                'SELECT id_puesto, nombre, slug, descripcion, estado FROM trabaja_puesto WHERE id_puesto = ? LIMIT 1'
            );
            $st->execute([$id]);
            $row = $st->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                tcn_fail('Puesto no encontrado.');
            }
            echo json_encode(['ok' => true, 'data' => $row], JSON_UNESCAPED_UNICODE);
            break;

        case 'puesto_guardar':
            $id = tcn_int('id_puesto');
            $nombre = trim((string) ($_POST['nombre'] ?? ''));
            $estado = trim((string) ($_POST['estado'] ?? 'vigente'));
            $desc = trim((string) ($_POST['descripcion'] ?? ''));
            if ($nombre === '') {
                tcn_fail('El nombre del puesto es obligatorio.');
            }
            if (!in_array($estado, trabaja_puesto_estados(), true)) {
                $estado = 'vigente';
            }
            $slug = trabaja_slug_unico_puesto($pdo, $nombre, $id);
            if ($id > 0) {
                $st = $pdo->prepare(
                    'UPDATE trabaja_puesto SET nombre = :n, slug = :s, descripcion = :d, estado = :e
                     WHERE id_puesto = :id LIMIT 1'
                );
                $st->execute([
                    ':n' => $nombre,
                    ':s' => $slug,
                    ':d' => $desc !== '' ? $desc : null,
                    ':e' => $estado,
                    ':id' => $id,
                ]);
            } else {
                $st = $pdo->prepare(
                    'INSERT INTO trabaja_puesto (nombre, slug, descripcion, estado)
                     VALUES (:n, :s, :d, :e)'
                );
                $st->execute([
                    ':n' => $nombre,
                    ':s' => $slug,
                    ':d' => $desc !== '' ? $desc : null,
                    ':e' => $estado,
                ]);
                $id = (int) $pdo->lastInsertId();
            }
            echo json_encode(['ok' => true, 'msg' => 'Puesto guardado.', 'id_puesto' => $id], JSON_UNESCAPED_UNICODE);
            break;

        case 'puesto_eliminar':
            $id = tcn_int('id_puesto');
            if ($id <= 0) {
                tcn_fail('ID inválido.');
            }
            $chk = $pdo->prepare('SELECT COUNT(*) FROM trabaja_postulacion_puesto WHERE id_puesto = ?');
            $chk->execute([$id]);
            if ((int) $chk->fetchColumn() > 0) {
                // Soft: marcar inactivo en vez de borrar histórico
                $pdo->prepare("UPDATE trabaja_puesto SET estado = 'inactivo' WHERE id_puesto = ?")->execute([$id]);
                echo json_encode([
                    'ok' => true,
                    'msg' => 'El puesto tiene postulaciones; se marcó como inactivo.',
                ], JSON_UNESCAPED_UNICODE);
                break;
            }
            $pdo->prepare('DELETE FROM trabaja_puesto WHERE id_puesto = ? LIMIT 1')->execute([$id]);
            echo json_encode(['ok' => true, 'msg' => 'Puesto eliminado.'], JSON_UNESCAPED_UNICODE);
            break;

        case 'postulaciones_listar':
            try {
                trabaja_postulaciones_purgar_vencidas($pdo);
            } catch (Throwable $e) {
                error_log('trabaja purge admin listar: ' . $e->getMessage());
            }
            $page = max(1, tcn_int('page', 1));
            $perPage = admin_pagination_allowed_per_page((int) ($_GET['per_page'] ?? $_POST['per_page'] ?? 15));
            $q = trim((string) ($_GET['q'] ?? $_POST['q'] ?? ''));
            $estado = trim((string) ($_GET['estado'] ?? $_POST['estado'] ?? ''));
            $idPuesto = tcn_int('id_puesto');
            $desde = trim((string) ($_GET['desde'] ?? $_POST['desde'] ?? ''));
            $hasta = trim((string) ($_GET['hasta'] ?? $_POST['hasta'] ?? ''));
            $sortCol = trim((string) ($_GET['sort'] ?? 'fecha_registro'));
            $sortDir = strtoupper(trim((string) ($_GET['dir'] ?? 'DESC')));
            $allowed = [
                'fecha_registro' => 't.fecha_registro',
                'nombres' => 't.nombres',
                'dni' => 't.dni',
                'estado_revision' => 't.estado_revision',
            ];
            if (!isset($allowed[$sortCol])) {
                $sortCol = 'fecha_registro';
            }
            $sortDir = $sortDir === 'ASC' ? 'ASC' : 'DESC';

            $where = ['1=1'];
            $params = [];
            if ($q !== '') {
                $where[] = '(t.nombres LIKE :q OR t.apellidos LIKE :q OR t.dni LIKE :q OR t.email LIKE :q)';
                $params[':q'] = '%' . $q . '%';
            }
            if ($estado !== '' && in_array($estado, trabaja_postulacion_estados_revision(), true)) {
                $where[] = 't.estado_revision = :er';
                $params[':er'] = $estado;
            }
            if ($idPuesto > 0) {
                $where[] = 'EXISTS (
                    SELECT 1 FROM trabaja_postulacion_puesto pp
                    WHERE pp.id_postulacion = t.id_postulacion AND pp.id_puesto = :idp
                )';
                $params[':idp'] = $idPuesto;
            }
            if ($desde !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $desde)) {
                $where[] = 'DATE(t.fecha_registro) >= :desde';
                $params[':desde'] = $desde;
            }
            if ($hasta !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $hasta)) {
                $where[] = 'DATE(t.fecha_registro) <= :hasta';
                $params[':hasta'] = $hasta;
            }
            $whereSql = ' WHERE ' . implode(' AND ', $where);

            $stc = $pdo->prepare('SELECT COUNT(*) FROM trabaja_postulacion t' . $whereSql);
            $stc->execute($params);
            $meta = admin_pagination_meta($page, $perPage, (int) $stc->fetchColumn());

            $st = $pdo->prepare(
                'SELECT t.id_postulacion, t.nombres, t.apellidos, t.dni, t.email, t.telefono,
                        t.nota, t.estado_revision, t.fecha_registro
                 FROM trabaja_postulacion t' . $whereSql .
                ' ORDER BY ' . $allowed[$sortCol] . ' ' . $sortDir .
                ' LIMIT ' . (int) $meta['per_page'] . ' OFFSET ' . (int) $meta['offset']
            );
            $st->execute($params);
            $rows = [];
            while ($row = $st->fetch(PDO::FETCH_ASSOC)) {
                $id = (int) $row['id_postulacion'];
                $puestos = trabaja_postulacion_puestos($pdo, $id);
                $row['puestos'] = $puestos;
                $row['puestos_texto'] = implode(', ', array_column($puestos, 'nombre'));
                $rows[] = $row;
            }
            echo json_encode(['ok' => true, 'data' => $rows, 'pagination' => $meta], JSON_UNESCAPED_UNICODE);
            break;

        case 'postulacion_obtener':
            $id = tcn_int('id_postulacion');
            if ($id <= 0) {
                tcn_fail('ID inválido.');
            }
            $st = $pdo->prepare('SELECT * FROM trabaja_postulacion WHERE id_postulacion = ? LIMIT 1');
            $st->execute([$id]);
            $row = $st->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                tcn_fail('Postulación no encontrada.');
            }
            $row['puestos'] = trabaja_postulacion_puestos($pdo, $id);
            $row['puestos_ids'] = array_column($row['puestos'], 'id_puesto');
            // No exponer ruta cruda al front salvo para armar enlace admin
            $row['cv_disponible'] = trabaja_cv_ruta_valida((string) ($row['cv_ruta'] ?? ''));
            unset($row['ip']);
            echo json_encode(['ok' => true, 'data' => $row], JSON_UNESCAPED_UNICODE);
            break;

        case 'postulacion_guardar':
            $id = tcn_int('id_postulacion');
            if ($id <= 0) {
                tcn_fail('ID inválido.');
            }
            $estado = trim((string) ($_POST['estado_revision'] ?? 'nuevo'));
            if (!in_array($estado, trabaja_postulacion_estados_revision(), true)) {
                tcn_fail('Estado de revisión no válido.');
            }
            $nota = trim((string) ($_POST['nota'] ?? ''));
            $obs = trim((string) ($_POST['observacion'] ?? ''));
            if (mb_strlen($nota) > 255) {
                tcn_fail('La nota es demasiado larga.');
            }

            $puestosRaw = $_POST['puestos'] ?? [];
            if (!is_array($puestosRaw)) {
                $puestosRaw = [$puestosRaw];
            }
            $idsPuesto = array_values(array_unique(array_filter(array_map('intval', $puestosRaw), static fn ($x) => $x > 0)));
            if ($idsPuesto === []) {
                tcn_fail('Selecciona al menos un puesto para la postulación.');
            }
            // Admin puede asignar también inactivos (histórico)
            $place = implode(',', array_fill(0, count($idsPuesto), '?'));
            $chk = $pdo->prepare("SELECT id_puesto FROM trabaja_puesto WHERE id_puesto IN ($place)");
            $chk->execute($idsPuesto);
            $idsOk = array_map('intval', $chk->fetchAll(PDO::FETCH_COLUMN) ?: []);
            if ($idsOk === []) {
                tcn_fail('Puestos no válidos.');
            }

            $st = $pdo->prepare(
                'UPDATE trabaja_postulacion SET
                    estado_revision = :e,
                    nota = :n,
                    observacion = :o
                 WHERE id_postulacion = :id LIMIT 1'
            );
            $st->execute([
                ':e' => $estado,
                ':n' => $nota !== '' ? $nota : null,
                ':o' => $obs !== '' ? $obs : null,
                ':id' => $id,
            ]);
            trabaja_postulacion_sync_puestos($pdo, $id, $idsOk);
            echo json_encode(['ok' => true, 'msg' => 'Evaluación guardada.'], JSON_UNESCAPED_UNICODE);
            break;

        default:
            tcn_fail('Acción no válida.');
    }
} catch (Throwable $e) {
    error_log('admin trabaja_con_nosotros_model: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Error en el servidor.'], JSON_UNESCAPED_UNICODE);
}
