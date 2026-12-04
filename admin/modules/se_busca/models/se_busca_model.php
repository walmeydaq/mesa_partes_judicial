<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../includes/api_bootstrap.php';
admin_api_bootstrap(['auth' => 'admin']);
require_once __DIR__ . '/../../../includes/pagination_helper.php';
require_once __DIR__ . '/../../../../includes/se_busca_helper.php';
require_once __DIR__ . '/../../../../includes/security_helper.php';

$pdo = $GLOBALS['pdo'];
$action = $_GET['action'] ?? $_POST['action'] ?? 'listar';

function sb_post_int(string $key, int $default = 0): int
{
    if (!array_key_exists($key, $_POST)) {
        return $default;
    }
    $v = trim((string) $_POST[$key]);
    return $v === '' ? $default : (int) $v;
}

function sb_post_str(string $key, ?string $default = null): ?string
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
            $page = max(1, sb_post_int('page', (int) ($_GET['page'] ?? 1)));
            $perPage = admin_pagination_allowed_per_page((int) ($_GET['per_page'] ?? $_POST['per_page'] ?? 15));
            $q = trim((string) ($_GET['q'] ?? $_POST['q'] ?? ''));
            $estado = trim((string) ($_GET['estado'] ?? $_POST['estado'] ?? ''));
            $tipo = trim((string) ($_GET['tipo'] ?? $_POST['tipo'] ?? ''));

            $where = ['1=1'];
            $params = [];
            if ($q !== '') {
                $where[] = '(a.titulo LIKE :q OR a.nombre_buscado LIKE :q OR a.descripcion LIKE :q OR u.nombres LIKE :q OR u.apellidos LIKE :q)';
                $params[':q'] = '%' . $q . '%';
            }
            if ($estado !== '' && in_array($estado, ['pendiente', 'publicado', 'rechazado', 'encontrado', 'cerrado'], true)) {
                $where[] = 'a.estado = :estado';
                $params[':estado'] = $estado;
            }
            if ($tipo !== '' && se_busca_tipo_es_valido($tipo)) {
                $where[] = 'a.tipo = :tipo';
                $params[':tipo'] = $tipo;
            }
            $whereSql = ' WHERE ' . implode(' AND ', $where);

            $stCount = $pdo->prepare(
                'SELECT COUNT(*) FROM se_busca_aviso a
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
                'id_aviso' => 'a.id_aviso',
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
                    FROM se_busca_aviso a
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
            $ids = array_map(static fn(array $row): int => (int) ($row['id_aviso'] ?? 0), $rawRows);
            $imagenesLote = se_busca_imagenes_por_avisos($pdo, $ids);
            $rows = [];
            foreach ($rawRows as $row) {
                $id = (int) ($row['id_aviso'] ?? 0);
                $item = se_busca_fila_cuenta($row, $imagenesLote[$id] ?? null);
                $item['usuario_nombre'] = trim((string) ($row['nombres'] ?? '') . ' ' . (string) ($row['apellidos'] ?? ''));
                $item['usuario_email'] = (string) ($row['email'] ?? '');
                $rows[] = $item;
            }

            echo json_encode(['ok' => true, 'data' => $rows, 'pagination' => $meta], JSON_UNESCAPED_UNICODE);
            exit;

        case 'obtener':
            $id = max(0, (int) ($_GET['id_aviso'] ?? $_POST['id_aviso'] ?? 0));
            if ($id <= 0) {
                admin_api_deny(400, 'ID inválido');
            }
            $st = $pdo->prepare(
                'SELECT a.*, u.nombres, u.apellidos, u.email
                 FROM se_busca_aviso a
                 INNER JOIN usuario u ON u.id_usuario = a.id_usuario
                 WHERE a.id_aviso = ? LIMIT 1'
            );
            $st->execute([$id]);
            $row = $st->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                admin_api_deny(404, 'Aviso no encontrado');
            }
            $imgs = se_busca_imagenes_por_avisos($pdo, [$id]);
            $item = se_busca_fila_cuenta($row, $imgs[$id] ?? null);
            $item['usuario_nombre'] = trim((string) ($row['nombres'] ?? '') . ' ' . (string) ($row['apellidos'] ?? ''));
            $item['usuario_email'] = (string) ($row['email'] ?? '');
            echo json_encode(['ok' => true, 'data' => $item], JSON_UNESCAPED_UNICODE);
            exit;

        case 'aprobar':
            if (!security_csrf_validate($_POST['csrf_token'] ?? '')) {
                admin_api_deny(403, 'Token CSRF inválido');
            }
            $id = sb_post_int('id_aviso', (int) ($_GET['id_aviso'] ?? 0));
            if ($id <= 0) {
                admin_api_deny(400, 'ID inválido');
            }
            $st = $pdo->prepare('SELECT id_aviso, estado, tipo, titulo, slug FROM se_busca_aviso WHERE id_aviso = ? LIMIT 1');
            $st->execute([$id]);
            $row = $st->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                admin_api_deny(404, 'Aviso no encontrado');
            }
            if ((string) $row['estado'] !== 'pendiente') {
                admin_api_deny(400, 'Solo se pueden aprobar avisos pendientes');
            }
            $now = date('Y-m-d H:i:s');
            $stUp = $pdo->prepare(
                "UPDATE se_busca_aviso
                 SET estado = 'publicado', fecha_publicacion = ?, motivo_rechazo = NULL
                 WHERE id_aviso = ?"
            );
            $stUp->execute([$now, $id]);
            if (trim((string) ($row['slug'] ?? '')) === '') {
                se_busca_asignar_slug($pdo, $id, (string) ($row['tipo'] ?? ''), (string) ($row['titulo'] ?? ''));
            }
            se_busca_invalidar_cache();
            echo json_encode(['ok' => true, 'msg' => 'Aviso publicado'], JSON_UNESCAPED_UNICODE);
            exit;

        case 'rechazar':
            if (!security_csrf_validate($_POST['csrf_token'] ?? '')) {
                admin_api_deny(403, 'Token CSRF inválido');
            }
            $id = sb_post_int('id_aviso', 0);
            $motivo = sb_post_str('motivo_rechazo', '') ?? '';
            if ($id <= 0) {
                admin_api_deny(400, 'ID inválido');
            }
            $st = $pdo->prepare('SELECT estado FROM se_busca_aviso WHERE id_aviso = ? LIMIT 1');
            $st->execute([$id]);
            $estado = (string) ($st->fetchColumn() ?: '');
            if ($estado !== 'pendiente') {
                admin_api_deny(400, 'Solo se pueden rechazar avisos pendientes');
            }
            $stUp = $pdo->prepare(
                "UPDATE se_busca_aviso SET estado = 'rechazado', motivo_rechazo = ? WHERE id_aviso = ?"
            );
            $stUp->execute([$motivo !== '' ? mb_substr($motivo, 0, 255) : null, $id]);
            se_busca_invalidar_cache();
            echo json_encode(['ok' => true, 'msg' => 'Aviso rechazado'], JSON_UNESCAPED_UNICODE);
            exit;

        case 'marcar_encontrado':
            if (!security_csrf_validate($_POST['csrf_token'] ?? '')) {
                admin_api_deny(403, 'Token CSRF inválido');
            }
            $id = sb_post_int('id_aviso', 0);
            if ($id <= 0) {
                admin_api_deny(400, 'ID inválido');
            }
            $st = $pdo->prepare('SELECT estado FROM se_busca_aviso WHERE id_aviso = ? LIMIT 1');
            $st->execute([$id]);
            $estado = (string) ($st->fetchColumn() ?: '');
            if ($estado !== 'publicado') {
                admin_api_deny(400, 'Solo se pueden marcar como encontrados avisos publicados');
            }
            $stUp = $pdo->prepare(
                "UPDATE se_busca_aviso SET estado = 'encontrado', fecha_cierre = NOW() WHERE id_aviso = ?"
            );
            $stUp->execute([$id]);
            se_busca_invalidar_cache();
            echo json_encode(['ok' => true, 'msg' => 'Aviso marcado como encontrado'], JSON_UNESCAPED_UNICODE);
            exit;

        case 'cerrar':
            if (!security_csrf_validate($_POST['csrf_token'] ?? '')) {
                admin_api_deny(403, 'Token CSRF inválido');
            }
            $id = sb_post_int('id_aviso', 0);
            if ($id <= 0) {
                admin_api_deny(400, 'ID inválido');
            }
            $st = $pdo->prepare('SELECT estado FROM se_busca_aviso WHERE id_aviso = ? LIMIT 1');
            $st->execute([$id]);
            $estado = (string) ($st->fetchColumn() ?: '');
            if (!in_array($estado, ['publicado', 'encontrado'], true)) {
                admin_api_deny(400, 'Solo se pueden cerrar avisos publicados o encontrados');
            }
            $stUp = $pdo->prepare(
                "UPDATE se_busca_aviso SET estado = 'cerrado', fecha_cierre = NOW() WHERE id_aviso = ?"
            );
            $stUp->execute([$id]);
            se_busca_invalidar_cache();
            echo json_encode(['ok' => true, 'msg' => 'Aviso cerrado'], JSON_UNESCAPED_UNICODE);
            exit;

        default:
            admin_api_deny(400, 'Acción no válida');
    }
} catch (Throwable $e) {
    error_log('se_busca admin model: ' . $e->getMessage());
    admin_api_deny(500, 'Error del servidor');
}
