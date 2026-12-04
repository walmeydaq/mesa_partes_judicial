<?php
declare(strict_types=1);
require_once __DIR__ . '/../../../includes/api_bootstrap.php';
admin_api_bootstrap(['auth' => 'admin']);
require_once __DIR__ . '/../../../includes/pagination_helper.php';
require_once __DIR__ . '/../../../../includes/marketplace_helper.php';

$pdo = $GLOBALS['pdo'];
$action = (string) ($_GET['action'] ?? $_POST['action'] ?? 'listar');

try {
    if ($action === 'listar') {
        $pageReq = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = admin_pagination_allowed_per_page(isset($_GET['per_page']) ? (int) $_GET['per_page'] : null);
        $filtros = [
            'q' => trim((string) ($_GET['q'] ?? '')),
            'estado' => trim((string) ($_GET['estado'] ?? '')),
            'categoria' => (int) ($_GET['categoria'] ?? 0),
            'sort' => 'nuevos_admin',
            'dir' => 'DESC',
        ];
        $revision = trim((string) ($_GET['revision'] ?? ''));
        if ($revision === 'nuevos') {
            $filtros['visto_admin'] = 0;
        }
        $total = marketplace_listar_count($pdo, $filtros, false);
        $meta = admin_pagination_meta($pageReq, $perPage, $total);
        $rows = marketplace_listar($pdo, $filtros, $meta['per_page'], $meta['offset'], false);
        foreach ($rows as &$r) {
            $r['precio_label'] = marketplace_precio_label($r);
            $r['es_nuevo'] = ((int) ($r['visto_admin'] ?? 1)) === 0;
        }
        unset($r);
        echo json_encode([
            'ok' => true,
            'data' => $rows,
            'pagination' => $meta,
            'nuevos' => marketplace_count_nuevos_admin($pdo),
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'obtener') {
        $id = (int) ($_GET['id'] ?? 0);
        $row = marketplace_obtener_por_id($pdo, $id, true);
        if (!$row) {
            admin_api_deny(404, 'Producto no encontrado');
        }
        marketplace_marcar_visto_admin($pdo, $id);
        $row['visto_admin'] = 1;
        $row['es_nuevo'] = false;
        $row['precio_label'] = marketplace_precio_label($row);
        echo json_encode([
            'ok' => true,
            'data' => $row,
            'nuevos' => marketplace_count_nuevos_admin($pdo),
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'categorias_listar') {
        $st = $pdo->query('SELECT * FROM marketplace_categoria ORDER BY orden ASC, nombre ASC');
        echo json_encode(['ok' => true, 'data' => $st ? ($st->fetchAll(PDO::FETCH_ASSOC) ?: []) : []], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'get_config') {
        $cfg = marketplace_config($pdo);
        echo json_encode(['ok' => true, 'data' => $cfg], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'valoraciones_listar') {
        $pageReq = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = admin_pagination_allowed_per_page(isset($_GET['per_page']) ? (int) $_GET['per_page'] : null);
        $estado = trim((string) ($_GET['estado'] ?? ''));
        $q = trim((string) ($_GET['q'] ?? ''));
        $where = ['1=1'];
        $params = [];
        if (in_array($estado, ['activo', 'oculto'], true)) {
            $where[] = 'v.estado = ?';
            $params[] = $estado;
        }
        if ($q !== '') {
            $where[] = '(CONCAT(IFNULL(uv.nombres,\'\'),\' \',IFNULL(uv.apellidos,\'\')) LIKE ?
                        OR CONCAT(IFNULL(ua.nombres,\'\'),\' \',IFNULL(ua.apellidos,\'\')) LIKE ?
                        OR v.comentario LIKE ?)';
            $like = '%' . $q . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }
        $sqlWhere = implode(' AND ', $where);
        $stCount = $pdo->prepare(
            "SELECT COUNT(*) FROM marketplace_vendedor_valoracion v
             INNER JOIN usuario uv ON uv.id_usuario = v.id_vendedor
             INNER JOIN usuario ua ON ua.id_usuario = v.id_usuario
             WHERE {$sqlWhere}"
        );
        $stCount->execute($params);
        $total = (int) $stCount->fetchColumn();
        $meta = admin_pagination_meta($pageReq, $perPage, $total);
        $st = $pdo->prepare(
            "SELECT v.*, 
                    CONCAT(IFNULL(uv.nombres,''),' ',IFNULL(uv.apellidos,'')) AS vendedor_nombre,
                    CONCAT(IFNULL(ua.nombres,''),' ',IFNULL(ua.apellidos,'')) AS autor_nombre,
                    p.titulo AS producto_titulo
             FROM marketplace_vendedor_valoracion v
             INNER JOIN usuario uv ON uv.id_usuario = v.id_vendedor
             INNER JOIN usuario ua ON ua.id_usuario = v.id_usuario
             LEFT JOIN marketplace_producto p ON p.id_producto = v.id_producto
             WHERE {$sqlWhere}
             ORDER BY v.fecha_valoracion DESC
             LIMIT {$meta['per_page']} OFFSET {$meta['offset']}"
        );
        $st->execute($params);
        echo json_encode(['ok' => true, 'data' => $st->fetchAll(PDO::FETCH_ASSOC) ?: [], 'pagination' => $meta], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'reportes_listar') {
        $pageReq = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = admin_pagination_allowed_per_page(isset($_GET['per_page']) ? (int) $_GET['per_page'] : null);
        $estado = trim((string) ($_GET['estado'] ?? ''));
        $q = trim((string) ($_GET['q'] ?? ''));
        $where = ['1=1'];
        $params = [];
        if (in_array($estado, ['pendiente', 'revisado'], true)) {
            $where[] = 'r.estado = ?';
            $params[] = $estado;
        }
        if ($q !== '') {
            $where[] = '(CONCAT(IFNULL(uv.nombres,\'\'),\' \',IFNULL(uv.apellidos,\'\')) LIKE ?
                        OR CONCAT(IFNULL(ua.nombres,\'\'),\' \',IFNULL(ua.apellidos,\'\')) LIKE ?
                        OR r.comentario LIKE ?)';
            $like = '%' . $q . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }
        $sqlWhere = implode(' AND ', $where);
        $stCount = $pdo->prepare(
            "SELECT COUNT(*) FROM marketplace_vendedor_reporte r
             INNER JOIN usuario uv ON uv.id_usuario = r.id_vendedor
             INNER JOIN usuario ua ON ua.id_usuario = r.id_usuario
             WHERE {$sqlWhere}"
        );
        $stCount->execute($params);
        $total = (int) $stCount->fetchColumn();
        $meta = admin_pagination_meta($pageReq, $perPage, $total);
        $st = $pdo->prepare(
            "SELECT r.*,
                    CONCAT(IFNULL(uv.nombres,''),' ',IFNULL(uv.apellidos,'')) AS vendedor_nombre,
                    CONCAT(IFNULL(ua.nombres,''),' ',IFNULL(ua.apellidos,'')) AS autor_nombre,
                    p.titulo AS producto_titulo
             FROM marketplace_vendedor_reporte r
             INNER JOIN usuario uv ON uv.id_usuario = r.id_vendedor
             INNER JOIN usuario ua ON ua.id_usuario = r.id_usuario
             LEFT JOIN marketplace_producto p ON p.id_producto = r.id_producto
             WHERE {$sqlWhere}
             ORDER BY FIELD(r.estado,'pendiente','revisado'), r.fecha_reporte DESC
             LIMIT {$meta['per_page']} OFFSET {$meta['offset']}"
        );
        $st->execute($params);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
        foreach ($rows as &$row) {
            $row['motivo_label'] = marketplace_reporte_motivo_label((string) ($row['motivo'] ?? 'otro'));
        }
        unset($row);
        echo json_encode(['ok' => true, 'data' => $rows, 'pagination' => $meta], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        admin_api_deny(405, 'Método no permitido');
    }

    if ($action === 'marcar_visto') {
        $id = (int) ($_POST['id_producto'] ?? 0);
        if ($id <= 0) {
            admin_api_deny(400, 'Producto no válido');
        }
        marketplace_marcar_visto_admin($pdo, $id);
        echo json_encode([
            'ok' => true,
            'nuevos' => marketplace_count_nuevos_admin($pdo),
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'cambiar_estado') {
        $id = (int) ($_POST['id_producto'] ?? 0);
        $estado = (string) ($_POST['estado'] ?? '');
        if (!in_array($estado, ['activo', 'pausado', 'suspendido'], true)) {
            admin_api_deny(400, 'Estado no válido');
        }
        $st = $pdo->prepare('UPDATE marketplace_producto SET estado = ? WHERE id_producto = ?');
        $st->execute([$estado, $id]);
        echo json_encode(['ok' => true, 'msg' => 'Estado actualizado.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'destacar') {
        $id = (int) ($_POST['id_producto'] ?? 0);
        $dest = !empty($_POST['destacado']) ? 1 : 0;
        $pdo->prepare('UPDATE marketplace_producto SET destacado = ? WHERE id_producto = ?')->execute([$dest, $id]);
        echo json_encode(['ok' => true, 'msg' => $dest ? 'Marcado como destacado.' : 'Quitado de destacados.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'eliminar') {
        $id = (int) ($_POST['id_producto'] ?? 0);
        $stImg = $pdo->prepare('SELECT url_imagen FROM marketplace_producto_imagen WHERE id_producto = ?');
        $stImg->execute([$id]);
        $imgs = $stImg->fetchAll(PDO::FETCH_COLUMN) ?: [];
        $pdo->prepare('DELETE FROM marketplace_producto WHERE id_producto = ?')->execute([$id]);
        foreach ($imgs as $url) {
            marketplace_eliminar_imagen((string) $url);
        }
        echo json_encode(['ok' => true, 'msg' => 'Producto eliminado.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'categoria_guardar') {
        $id = (int) ($_POST['id_categoria'] ?? 0);
        $nombre = trim((string) ($_POST['nombre'] ?? ''));
        $icono = trim((string) ($_POST['icono'] ?? 'fa-tag'));
        $orden = max(0, (int) ($_POST['orden'] ?? 0));
        $estado = (string) ($_POST['estado'] ?? 'activo');
        if ($nombre === '') {
            admin_api_deny(400, 'Nombre obligatorio');
        }
        if (!preg_match('/^fa-[a-z0-9-]+$/', $icono)) {
            $icono = 'fa-tag';
        }
        if (!in_array($estado, ['activo', 'inactivo'], true)) {
            $estado = 'activo';
        }
        $slug = marketplace_slugify($nombre);
        if ($id > 0) {
            // slug único
            $base = $slug;
            $n = 1;
            while (true) {
                $st = $pdo->prepare('SELECT COUNT(*) FROM marketplace_categoria WHERE slug = ? AND id_categoria <> ?');
                $st->execute([$slug, $id]);
                if ((int) $st->fetchColumn() === 0) {
                    break;
                }
                $n++;
                $slug = $base . '-' . $n;
            }
            $pdo->prepare(
                'UPDATE marketplace_categoria SET nombre=?, slug=?, icono=?, orden=?, estado=? WHERE id_categoria=?'
            )->execute([$nombre, $slug, $icono, $orden, $estado, $id]);
            echo json_encode(['ok' => true, 'msg' => 'Categoría actualizada.', 'id' => $id], JSON_UNESCAPED_UNICODE);
        } else {
            $base = $slug;
            $n = 1;
            while (true) {
                $st = $pdo->prepare('SELECT COUNT(*) FROM marketplace_categoria WHERE slug = ?');
                $st->execute([$slug]);
                if ((int) $st->fetchColumn() === 0) {
                    break;
                }
                $n++;
                $slug = $base . '-' . $n;
            }
            $pdo->prepare(
                'INSERT INTO marketplace_categoria (nombre, slug, icono, orden, estado) VALUES (?,?,?,?,?)'
            )->execute([$nombre, $slug, $icono, $orden, $estado]);
            echo json_encode(['ok' => true, 'msg' => 'Categoría creada.', 'id' => (int) $pdo->lastInsertId()], JSON_UNESCAPED_UNICODE);
        }
        exit;
    }

    if ($action === 'categoria_eliminar') {
        $id = (int) ($_POST['id_categoria'] ?? 0);
        $st = $pdo->prepare('SELECT COUNT(*) FROM marketplace_producto WHERE id_categoria = ?');
        $st->execute([$id]);
        if ((int) $st->fetchColumn() > 0) {
            admin_api_deny(400, 'Hay productos en esta categoría. Desactívala en lugar de eliminarla.');
        }
        $pdo->prepare('DELETE FROM marketplace_categoria WHERE id_categoria = ?')->execute([$id]);
        echo json_encode(['ok' => true, 'msg' => 'Categoría eliminada.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'save_config') {
        $activo = !empty($_POST['activo']) ? 1 : 0;
        $max = max(1, min(200, (int) ($_POST['max_publicaciones'] ?? 20)));
        $pdo->prepare('UPDATE configuracion SET marketplace_activo = ?, marketplace_max_publicaciones = ?')
            ->execute([$activo, $max]);
        echo json_encode(['ok' => true, 'msg' => 'Configuración guardada.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'valoracion_estado') {
        $id = (int) ($_POST['id_valoracion'] ?? 0);
        $estado = (string) ($_POST['estado'] ?? '');
        if (!in_array($estado, ['activo', 'oculto'], true)) {
            admin_api_deny(400, 'Estado no válido');
        }
        $pdo->prepare('UPDATE marketplace_vendedor_valoracion SET estado = ? WHERE id_valoracion = ?')
            ->execute([$estado, $id]);
        echo json_encode(['ok' => true, 'msg' => $estado === 'oculto' ? 'Valoración ocultada.' : 'Valoración visible.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'reporte_revisar') {
        $id = (int) ($_POST['id_reporte'] ?? 0);
        $pdo->prepare(
            "UPDATE marketplace_vendedor_reporte
             SET estado = 'revisado', fecha_revision = NOW()
             WHERE id_reporte = ?"
        )->execute([$id]);
        echo json_encode(['ok' => true, 'msg' => 'Reporte marcado como revisado.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    admin_api_deny(400, 'Acción no válida');
} catch (Throwable $e) {
    admin_api_deny(400, $e->getMessage());
}
