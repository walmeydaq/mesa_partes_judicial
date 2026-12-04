<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../includes/api_bootstrap.php';
admin_api_bootstrap(['auth' => 'admin']);
require_once __DIR__ . '/../../../includes/pagination_helper.php';
require_once __DIR__ . '/../../../../includes/oferta_trabajo_helper.php';
require_once __DIR__ . '/../../../../includes/directorio_publicacion_helper.php';

$pdo = $GLOBALS['pdo'];
$action = $_GET['action'] ?? $_POST['action'] ?? 'listar';

function ot_post_int(string $key, int $default = 0): int
{
    if (!array_key_exists($key, $_POST) && !array_key_exists($key, $_GET)) {
        return $default;
    }
    $v = trim((string) ($_POST[$key] ?? $_GET[$key] ?? ''));
    return $v === '' ? $default : (int) $v;
}

try {
    switch ($action) {
        case 'listar':
            $page = max(1, ot_post_int('page', (int) ($_GET['page'] ?? 1)));
            $perPage = admin_pagination_allowed_per_page((int) ($_GET['per_page'] ?? $_POST['per_page'] ?? 15));
            $q = trim((string) ($_GET['q'] ?? $_POST['q'] ?? ''));
            $estado = trim((string) ($_GET['estado'] ?? $_POST['estado'] ?? ''));
            $idCategoria = (int) ($_GET['id_categoria'] ?? $_POST['id_categoria'] ?? 0);
            $idAfiliado = (int) ($_GET['id_afiliado'] ?? $_POST['id_afiliado'] ?? 0);
            $sortCol = trim((string) ($_GET['sort'] ?? 'fecha_registro'));
            $sortDir = strtoupper(trim((string) ($_GET['dir'] ?? 'DESC')));
            $allowedSorts = [
                'id_oferta' => 'o.id_oferta',
                'titulo' => 'o.titulo',
                'empresa_nombre' => 'o.empresa_nombre',
                'afiliado_slug' => 'a.slug',
                'categoria_nombre' => 'c.nombre',
                'estado' => 'o.estado',
                'visitas' => 'o.visitas',
                'fecha_registro' => 'o.fecha_registro',
            ];
            if (!array_key_exists($sortCol, $allowedSorts)) {
                $sortCol = 'fecha_registro';
            }
            $orderCol = $allowedSorts[$sortCol];
            $sortDir = ($sortDir === 'ASC') ? 'ASC' : 'DESC';

            $where = ['1=1'];
            $params = [];
            if ($q !== '') {
                $where[] = '(o.titulo LIKE :q OR o.empresa_nombre LIKE :q OR o.ubicacion LIKE :q OR a.nombre_comercial LIKE :q)';
                $params[':q'] = '%' . $q . '%';
            }
            if ($estado !== '' && in_array($estado, oferta_trabajo_estados(), true)) {
                $where[] = 'o.estado = :estado';
                $params[':estado'] = $estado;
            }
            if ($idCategoria > 0) {
                $where[] = 'o.id_categoria = :cat';
                $params[':cat'] = $idCategoria;
            }
            if ($idAfiliado > 0) {
                $where[] = 'o.id_afiliado = :af';
                $params[':af'] = $idAfiliado;
            }
            $whereSql = ' WHERE ' . implode(' AND ', $where);

            $stCount = $pdo->prepare(
                'SELECT COUNT(*) FROM oferta_trabajo o
                 INNER JOIN directorio_afiliados a ON a.id_afiliado = o.id_afiliado' . $whereSql
            );
            foreach ($params as $k => $v) {
                $stCount->bindValue($k, $v);
            }
            $stCount->execute();
            $total = (int) $stCount->fetchColumn();
            $meta = admin_pagination_meta($page, $perPage, $total);

            $sql = oferta_trabajo_select_base() . $whereSql
                . ' ORDER BY ' . $orderCol . ' ' . $sortDir . ' LIMIT ' . (int) $meta['per_page']
                . ' OFFSET ' . (int) $meta['offset'];
            $st = $pdo->prepare($sql);
            foreach ($params as $k => $v) {
                $st->bindValue($k, $v);
            }
            $st->execute();
            $rows = [];
            while ($row = $st->fetch(PDO::FETCH_ASSOC)) {
                $rows[] = oferta_trabajo_formatear_lista($row);
            }
            echo json_encode(['ok' => true, 'data' => $rows, 'pagination' => $meta], JSON_UNESCAPED_UNICODE);
            break;

        case 'obtener':
            $id = ot_post_int('id_oferta', (int) ($_GET['id_oferta'] ?? 0));
            if ($id <= 0) {
                echo json_encode(['ok' => false, 'msg' => 'ID inválido'], JSON_UNESCAPED_UNICODE);
                break;
            }
            $st = $pdo->prepare(oferta_trabajo_select_base() . ' WHERE o.id_oferta = ? LIMIT 1');
            $st->execute([$id]);
            $row = $st->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                admin_api_deny(404, 'No encontrado');
            }
            echo json_encode(['ok' => true, 'data' => oferta_trabajo_formatear_lista($row)], JSON_UNESCAPED_UNICODE);
            break;

        case 'categorias_listar':
            echo json_encode(['ok' => true, 'data' => oferta_trabajo_categorias_activas($pdo)], JSON_UNESCAPED_UNICODE);
            break;

        case 'afiliados_opciones':
            $st = $pdo->query(
                "SELECT id_afiliado, nombre_comercial FROM directorio_afiliados
                 WHERE estado = 'activo' ORDER BY nombre_comercial ASC"
            );
            echo json_encode(['ok' => true, 'data' => $st->fetchAll(PDO::FETCH_ASSOC)], JSON_UNESCAPED_UNICODE);
            break;

        case 'guardar':
            $idAfiliado = ot_post_int('id_afiliado');
            $idUsuario = (int) ($_SESSION['usuario']['id'] ?? $_SESSION['usuario']['id_usuario'] ?? 0);
            $result = oferta_trabajo_guardar($pdo, $_POST, $idAfiliado, $idUsuario, true);
            echo json_encode($result, JSON_UNESCAPED_UNICODE);
            break;

        case 'eliminar':
            $id = ot_post_int('id_oferta');
            if ($id <= 0) {
                echo json_encode(['ok' => false, 'msg' => 'ID inválido'], JSON_UNESCAPED_UNICODE);
                break;
            }
            $st = $pdo->prepare('SELECT url_imagen FROM oferta_trabajo WHERE id_oferta = ? LIMIT 1');
            $st->execute([$id]);
            $img = $st->fetchColumn();
            $pdo->prepare('DELETE FROM oferta_trabajo WHERE id_oferta = ?')->execute([$id]);
            if ($img) {
                oferta_trabajo_eliminar_imagen((string) $img);
            }
            oferta_trabajo_invalidar_cache();
            echo json_encode(['ok' => true, 'msg' => 'Oferta eliminada'], JSON_UNESCAPED_UNICODE);
            break;

        default:
            admin_api_deny(400, 'Acción no válida');
    }
} catch (Throwable $e) {
    admin_api_deny(400, $e->getMessage());
}
