<?php
declare(strict_types=1);
require_once __DIR__ . '/../../../includes/api_bootstrap.php';
admin_api_bootstrap(array (
  'auth' => 'admin',
));

if (!isset($_SESSION['usuario']) || (($_SESSION['usuario']['rol'] ?? '') !== 'admin')) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'msg' => 'Acceso no autorizado']);
    exit;
}

require_once __DIR__ . '/../../../../includes/image_upload_helper.php';
require_once __DIR__ . '/../../../../includes/producto_slug_helper.php';
require_once __DIR__ . '/../../../includes/pagination_helper.php';

$action = $_GET['action'] ?? $_POST['action'] ?? 'list';

try {
    if ($action === 'list') {
        $sortCol = $_GET['sort'] ?? 'orden';
        $sortDir = strtoupper($_GET['dir'] ?? 'ASC');

        $allowedSorts = [
            'id_subcategoria' => 's.id_subcategoria',
            'nombre' => 's.nombre',
            'categoria_nombre' => 'c.nombre',
            'orden' => 's.orden',
            'estado' => 's.estado',
        ];
        $sortKey = array_key_exists($sortCol, $allowedSorts)
            ? $sortCol
            : (array_key_exists('s.' . $sortCol, $allowedSorts) ? $sortCol : 'orden');
        if (!array_key_exists($sortKey, $allowedSorts)) {
            $sortKey = 'orden';
        }
        $orderColSql = $allowedSorts[$sortKey];
        $sortDir = ($sortDir === 'DESC') ? 'DESC' : 'ASC';

        $perPageAllowed = [15, 25, 50, 100];
        $requestedPer = $_GET['per_page'] ?? $_GET['limit'] ?? null;
        $perPage = admin_pagination_allowed_per_page(
            $requestedPer !== null && $requestedPer !== '' ? (int) $requestedPer : null,
            $perPageAllowed
        );
        $pageReq = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;

        $q = trim((string) ($_GET['q'] ?? ''));
        $estadoFiltro = trim((string) ($_GET['estado'] ?? ''));
        $idCategoriaFiltro = (int) ($_GET['id_categoria'] ?? 0);
        $where = [];
        $params = [];
        if ($q !== '') {
            $where[] = 's.nombre LIKE :q';
            $params[':q'] = '%' . $q . '%';
        }
        if ($estadoFiltro === 'activo' || $estadoFiltro === 'inactivo') {
            $where[] = 's.estado = :estado';
            $params[':estado'] = $estadoFiltro;
        }
        if ($idCategoriaFiltro > 0) {
            $where[] = 's.id_categoria = :id_cat';
            $params[':id_cat'] = $idCategoriaFiltro;
        }
        $whereSql = $where ? (' WHERE ' . implode(' AND ', $where)) : '';

        $stmtCount = $pdo->prepare(
            'SELECT COUNT(*) FROM subcategoria s JOIN categoria c ON s.id_categoria = c.id_categoria' . $whereSql
        );
        foreach ($params as $k => $v) {
            $stmtCount->bindValue($k, $v);
        }
        $stmtCount->execute();
        $totalItems = (int) $stmtCount->fetchColumn();
        $meta = admin_pagination_meta($pageReq, $perPage, $totalItems);

        $sql = "SELECT s.*, c.nombre as categoria_nombre, c.slug as categoria_slug
                FROM subcategoria s 
                JOIN categoria c ON s.id_categoria = c.id_categoria 
                $whereSql
                ORDER BY $orderColSql $sortDir
                LIMIT " . (int) $meta['per_page'] . ' OFFSET ' . (int) $meta['offset'];

        $stmt = $pdo->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->execute();
        echo json_encode([
            'ok' => true,
            'subcategorias' => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'total_items' => $meta['total_items'],
            'per_page' => $meta['per_page'],
            'page' => $meta['page'],
            'total_pages' => $meta['total_pages'],
        ]);
    } 
    elseif ($action === 'get_categorias') {
        $stmt = $pdo->query("SELECT id_categoria, nombre, slug FROM categoria WHERE estado='activo'");
        echo json_encode(['ok' => true, 'categorias' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    }
    elseif ($action === 'save') {
        $id = (int)($_POST['id_subcategoria'] ?? 0);
        $idCategoria = (int)($_POST['id_categoria'] ?? 0);
        $nombre = trim((string)($_POST['nombre'] ?? ''));
        $slugInput = trim((string)($_POST['slug'] ?? ''));
        $urlImagen = null;

        if ($idCategoria <= 0 || $nombre === '') {
            echo json_encode(['ok' => false, 'msg' => 'Categoría y nombre son obligatorios']);
            exit;
        }

        if (!empty($_FILES['imagen']['name'])) {
            $resImg = image_upload_procesar(
                $_FILES['imagen'],
                'img/subcategorias/',
                'subcat_',
                800
            );
            if (!$resImg['ok']) {
                echo json_encode(['ok' => false, 'msg' => $resImg['msg']]);
                exit;
            }
            $urlImagen = $resImg['db_url'];
        }

        if ($id > 0) {
            $stmtExist = $pdo->prepare("SELECT slug FROM subcategoria WHERE id_subcategoria = :id LIMIT 1");
            $stmtExist->execute([':id' => $id]);
            $slugActual = (string)($stmtExist->fetchColumn() ?: '');
            $slugBase = $slugInput !== '' ? $slugInput : ($slugActual !== '' ? $slugActual : $nombre);
            $slug = subcategoria_slug_unico($pdo, $idCategoria, $slugBase, $id);

            $sql = "UPDATE subcategoria SET nombre=?, id_categoria=?, slug=?, descripcion=?, orden=?, estado=? " . 
                  ($urlImagen ? ", url_imagen=?" : "") . " WHERE id_subcategoria=?";
            $params = [$nombre, $idCategoria, $slug, $_POST['descripcion'], $_POST['orden'], $_POST['estado']];
            if ($urlImagen) $params[] = $urlImagen;
            $params[] = $id;
            $pdo->prepare($sql)->execute($params);
        } else {
            $slug = subcategoria_slug_unico($pdo, $idCategoria, $slugInput !== '' ? $slugInput : $nombre, null);
            $sql = "INSERT INTO subcategoria (nombre, id_categoria, slug, descripcion, orden, url_imagen, estado) VALUES (?,?,?,?,?,?,?)";
            $pdo->prepare($sql)->execute([$nombre, $idCategoria, $slug, $_POST['descripcion'], $_POST['orden'], $urlImagen, $_POST['estado']]);
        }
        echo json_encode(['ok' => true, 'msg' => 'Guardado exitosamente']);
    }
    elseif ($action === 'move_orden') {
        $idSub = (int) ($_POST['id_subcategoria'] ?? 0);
        $direction = strtolower(trim((string) ($_POST['direction'] ?? '')));

        if ($idSub <= 0 || !in_array($direction, ['up', 'down'], true)) {
            echo json_encode(['ok' => false, 'msg' => 'Solicitud de orden inválida.']);
            exit;
        }

        $stmtRow = $pdo->prepare('SELECT id_subcategoria, id_categoria, orden FROM subcategoria WHERE id_subcategoria = :id');
        $stmtRow->execute([':id' => $idSub]);
        $row = $stmtRow->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            echo json_encode(['ok' => false, 'msg' => 'Subcategoría no encontrada.']);
            exit;
        }

        $stmtList = $pdo->prepare(
            'SELECT id_subcategoria, orden FROM subcategoria WHERE id_categoria = :idc ORDER BY orden ASC, id_subcategoria ASC'
        );
        $stmtList->execute([':idc' => (int) $row['id_categoria']]);
        $rows = $stmtList->fetchAll(PDO::FETCH_ASSOC);

        $index = null;
        foreach ($rows as $i => $r) {
            if ((int) $r['id_subcategoria'] === $idSub) {
                $index = $i;
                break;
            }
        }
        if ($index === null) {
            echo json_encode(['ok' => false, 'msg' => 'Subcategoría no encontrada en su categoría.']);
            exit;
        }

        $swapIndex = $direction === 'up' ? $index - 1 : $index + 1;
        if ($swapIndex < 0 || $swapIndex >= count($rows)) {
            echo json_encode(['ok' => false, 'msg' => 'No se puede mover más en esa dirección.']);
            exit;
        }

        $current = $rows[$index];
        $neighbor = $rows[$swapIndex];
        $pdo->beginTransaction();
        $stmtSwap = $pdo->prepare('UPDATE subcategoria SET orden = :orden WHERE id_subcategoria = :id');
        $stmtSwap->execute([':orden' => (int) $neighbor['orden'], ':id' => (int) $current['id_subcategoria']]);
        $stmtSwap->execute([':orden' => (int) $current['orden'], ':id' => (int) $neighbor['id_subcategoria']]);
        $pdo->commit();

        echo json_encode(['ok' => true, 'msg' => 'Orden actualizado.']);
        exit;
    }
    elseif ($action === 'delete') {
        $id = (int)($_POST['id_subcategoria'] ?? 0);
        if ($id > 0) {
            // Cambiamos el UPDATE por un DELETE para eliminar el registro físicamente
            $stmt = $pdo->prepare("DELETE FROM subcategoria WHERE id_subcategoria = :id");
            $stmt->execute([':id' => $id]);
            
            echo json_encode(['ok' => true, 'msg' => 'Subcategoría eliminada permanentemente.']);
        } else {
            echo json_encode(['ok' => false, 'msg' => 'ID inválido']);
        }
        exit;
    }
} catch (Throwable $e) {
    echo json_encode(['ok' => false, 'msg' => $e->getMessage()]);
}