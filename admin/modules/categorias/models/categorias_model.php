<?php
declare(strict_types=1);
require_once __DIR__ . '/../../../includes/api_bootstrap.php';
admin_api_bootstrap(array (
  'auth' => 'admin',
));
require_once __DIR__ . '/../../../includes/pagination_helper.php';
require_once __DIR__ . '/../../../../includes/producto_slug_helper.php';
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? $_POST['action'] ?? 'list';

try {
  // ==========================================================================
  // --- ACCIÓN: LISTAR (GET) CON ORDENAMIENTO ---
  // ==========================================================================
  if ($method === 'GET' && $action === 'list') {
    
    // 1. Capturar parámetros de ordenamiento
    $sortCol = $_GET['sort'] ?? 'orden'; // Orden por defecto
    $sortDir = strtoupper($_GET['dir'] ?? 'ASC');

    // 2. Lista blanca de columnas permitidas (Seguridad)
    $allowedSorts = [
        'id_categoria'   => 'id_categoria',
        'nombre'         => 'nombre',
        'slug'           => 'slug',
        'descripcion'    => 'descripcion',
        'orden'          => 'orden',
        'destacado'      => 'destacado',
        'estado'         => 'estado',
        'fecha_creacion' => 'fecha_creacion'
    ];

    // Validar columna
    if (!array_key_exists($sortCol, $allowedSorts)) {
        $sortCol = 'orden';
    }
    $orderColSql = $allowedSorts[$sortCol];
    
    // Validar dirección
    if ($sortDir !== 'ASC' && $sortDir !== 'DESC') {
        $sortDir = 'ASC';
    }

    $perPageAllowed = [15, 25, 50, 100];
    $requestedPer = $_GET['per_page'] ?? null;
    if ($requestedPer === null || $requestedPer === '') {
        $requestedPer = $_GET['limit'] ?? null;
    }
    $perPage = admin_pagination_allowed_per_page(
        $requestedPer !== null && $requestedPer !== '' ? (int) $requestedPer : null,
        $perPageAllowed
    );
    $pageReq = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;

    $q = trim((string) ($_GET['q'] ?? ''));
    $estadoFiltro = trim((string) ($_GET['estado'] ?? ''));
    $where = [];
    $params = [];
    if ($q !== '') {
        $where[] = '(nombre LIKE :q OR descripcion LIKE :q)';
        $params[':q'] = '%' . $q . '%';
    }
    if ($estadoFiltro === 'activo' || $estadoFiltro === 'inactivo') {
        $where[] = 'estado = :estado';
        $params[':estado'] = $estadoFiltro;
    }
    $whereSql = $where ? (' WHERE ' . implode(' AND ', $where)) : '';

    $stmtCount = $pdo->prepare('SELECT COUNT(*) FROM categoria' . $whereSql);
    foreach ($params as $k => $v) {
        $stmtCount->bindValue($k, $v);
    }
    $stmtCount->execute();
    $totalItems = (int) $stmtCount->fetchColumn();
    $meta = admin_pagination_meta($pageReq, $perPage, $totalItems);

    $sql = "SELECT id_categoria, nombre, slug, descripcion, url_imagen, orden, destacado, estado, fecha_creacion 
          FROM categoria 
          $whereSql
          ORDER BY $orderColSql $sortDir
          LIMIT " . (int) $meta['per_page'] . " OFFSET " . (int) $meta['offset'];

    $stmt = $pdo->prepare($sql);
    foreach ($params as $k => $v) {
        $stmt->bindValue($k, $v);
    }
    $stmt->execute();
    $categorias = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'ok' => true,
        'categorias' => $categorias,
        'total_items' => $meta['total_items'],
        'per_page' => $meta['per_page'],
        'page' => $meta['page'],
        'total_pages' => $meta['total_pages'],
        'pages' => $meta['total_pages'],
        'current' => $meta['page'],
    ]);
    exit;
  }

  // ==========================================================================
  // --- ACCIÓN: GUARDAR (POST) ---
  // ==========================================================================
  if ($method === 'POST' && $action === 'save') {
    $id = (int)($_POST['id_categoria'] ?? 0);
    $nombre = trim($_POST['nombre'] ?? '');
    $slugInput = trim((string)($_POST['slug'] ?? ''));
    $descripcion = trim($_POST['descripcion'] ?? '');
    $orden = (int)($_POST['orden'] ?? 0);
    $estado = $_POST['estado'] === 'inactivo' ? 'inactivo' : 'activo';
    $destacado = (int)($_POST['destacado'] ?? 0);

    if ($nombre === '') {
      echo json_encode(['ok' => false, 'msg' => 'El nombre es obligatorio']);
      exit;
    }

    // Procesamiento de imagen (sin cambios en la lógica, solo resumido aquí)
    $urlImagen = null;
    $uploadDir = __DIR__ . '/../../../../img/categorias/';
    
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0775, true);

    if (!empty($_FILES['imagen']['name'])) {
      $file = $_FILES['imagen'];
      if ($file['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
            $infoImagen = getimagesize($file['tmp_name']);
            if ($infoImagen) {
                $anchoOrig = $infoImagen[0];
                $altoOrig = $infoImagen[1];
                $tipoImagen = $infoImagen[2];
                $origen = null;
                switch ($tipoImagen) {
                    case IMAGETYPE_JPEG: $origen = imagecreatefromjpeg($file['tmp_name']); break;
                    case IMAGETYPE_PNG:  $origen = imagecreatefrompng($file['tmp_name']); break;
                    case IMAGETYPE_WEBP: $origen = imagecreatefromwebp($file['tmp_name']); break;
                }
                if ($origen) {
                    $tamanoConfig = [
                        ['ancho' => 800, 'sufijo' => ''],
                        ['ancho' => 512, 'sufijo' => '_medium'],
                        ['ancho' => 256, 'sufijo' => '_small']
                    ];
                    $baseName = 'cat_' . time() . '_' . bin2hex(random_bytes(3));
                    foreach ($tamanoConfig as $conf) {
                        $nuevoAncho = $conf['ancho'];
                        $ratio = ($anchoOrig > $nuevoAncho) ? $anchoOrig / $nuevoAncho : 1;
                        $nuevoAlto = $altoOrig / $ratio;
                        if($anchoOrig <= $nuevoAncho) { $nuevoAncho = $anchoOrig; $nuevoAlto = $altoOrig; }

                        $lienzo = imagecreatetruecolor((int)$nuevoAncho, (int)$nuevoAlto);
                        imagefill($lienzo, 0, 0, imagecolorallocate($lienzo, 255, 255, 255));
                        imagecopyresampled($lienzo, $origen, 0, 0, 0, 0, (int)$nuevoAncho, (int)$nuevoAlto, $anchoOrig, $altoOrig);
                        
                        $nombreArchivo = $baseName . $conf['sufijo'] . '.webp';
                        imagewebp($lienzo, $uploadDir . $nombreArchivo, 80);
                        imagedestroy($lienzo);
                        if ($conf['sufijo'] === '') $urlImagen = '../../img/categorias/' . $nombreArchivo;
                    }
                    imagedestroy($origen);
                }
            }
        }
      }
    }

    if ($id > 0) {
      $stmtExist = $pdo->prepare("SELECT slug FROM categoria WHERE id_categoria = :id LIMIT 1");
      $stmtExist->execute([':id' => $id]);
      $slugActual = (string)($stmtExist->fetchColumn() ?: '');
      $slugBase = $slugInput !== '' ? $slugInput : ($slugActual !== '' ? $slugActual : $nombre);
      $slug = categoria_slug_unico($pdo, $slugBase, $id);

      if ($urlImagen === null) {
        $stmt = $pdo->prepare("SELECT url_imagen FROM categoria WHERE id_categoria = :id");
        $stmt->execute([':id' => $id]);
        $urlImagen = $stmt->fetchColumn();
      }
      $sql = "UPDATE categoria SET nombre=:n, slug=:slug, descripcion=:d, url_imagen=:u, orden=:o, destacado=:des, estado=:e WHERE id_categoria=:id";
      $pdo->prepare($sql)->execute([':n'=>$nombre, ':slug' => $slug, ':d'=>$descripcion?:null, ':u'=>$urlImagen, ':o'=>$orden, ':des'=>$destacado, ':e'=>$estado, ':id'=>$id]);
      echo json_encode(['ok' => true, 'msg' => 'Categoría actualizada.']);
    } else {
      $slug = categoria_slug_unico($pdo, $slugInput !== '' ? $slugInput : $nombre, null);
      $sql = "INSERT INTO categoria (nombre, slug, descripcion, url_imagen, orden, destacado, estado) VALUES (:n, :slug, :d, :u, :o, :des, :e)";
      $pdo->prepare($sql)->execute([':n'=>$nombre, ':slug' => $slug, ':d'=>$descripcion?:null, ':u'=>$urlImagen, ':o'=>$orden, ':des'=>$destacado, ':e'=>$estado]);      echo json_encode(['ok' => true, 'msg' => 'Categoría registrada.']);
    }
    exit;
  }

  // ==========================================================================
  // --- ACCIÓN: MOVER ORDEN (POST) ---
  // ==========================================================================
  if ($method === 'POST' && $action === 'move_orden') {
    $idCategoria = (int) ($_POST['id_categoria'] ?? 0);
    $direction = strtolower(trim((string) ($_POST['direction'] ?? '')));

    if ($idCategoria <= 0 || !in_array($direction, ['up', 'down'], true)) {
      echo json_encode(['ok' => false, 'msg' => 'Solicitud de orden inválida.']);
      exit;
    }

    $stmtBanner = $pdo->prepare('SELECT id_categoria, orden FROM categoria WHERE id_categoria = :id');
    $stmtBanner->execute([':id' => $idCategoria]);
    $row = $stmtBanner->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
      echo json_encode(['ok' => false, 'msg' => 'Categoría no encontrada.']);
      exit;
    }

    $stmtList = $pdo->query('SELECT id_categoria, orden FROM categoria ORDER BY orden ASC, id_categoria ASC');
    $rows = $stmtList->fetchAll(PDO::FETCH_ASSOC);

    $index = null;
    foreach ($rows as $i => $r) {
      if ((int) $r['id_categoria'] === $idCategoria) {
        $index = $i;
        break;
      }
    }

    if ($index === null) {
      echo json_encode(['ok' => false, 'msg' => 'Categoría no encontrada en el listado.']);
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
    $stmtSwap = $pdo->prepare('UPDATE categoria SET orden = :orden WHERE id_categoria = :id');
    $stmtSwap->execute([':orden' => (int) $neighbor['orden'], ':id' => (int) $current['id_categoria']]);
    $stmtSwap->execute([':orden' => (int) $current['orden'], ':id' => (int) $neighbor['id_categoria']]);
    $pdo->commit();

    echo json_encode(['ok' => true, 'msg' => 'Orden actualizado.']);
    exit;
  }

  // ==========================================================================
  // --- ACCIÓN: ELIMINAR (POST) ---
  // ==========================================================================
  if ($method === 'POST' && $action === 'delete') {
    $id = (int)($_POST['id_categoria'] ?? 0);
    if ($id > 0) {
        $pdo->prepare("UPDATE categoria SET estado = 'inactivo' WHERE id_categoria = :id")->execute([':id' => $id]);
        echo json_encode(['ok' => true, 'msg' => 'Categoría desactivada.']);
    } else {
        echo json_encode(['ok' => false, 'msg' => 'ID inválido']);
    }
    exit;
  }

  http_response_code(400);
  echo json_encode(['ok' => false, 'msg' => 'Acción no válida']);

} catch (Throwable $e) {
  http_response_code(500);
  echo json_encode(['ok' => false, 'msg' => 'Error: ' . $e->getMessage()]);
}