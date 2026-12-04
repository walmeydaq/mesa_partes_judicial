<?php
require_once __DIR__ . '/../../../includes/api_bootstrap.php';
admin_api_bootstrap(array (
  'auth' => 'roles',
  'roles' => 
  array (
    0 => 'admin',
    1 => 'asociado',
  ),
));

$usuarioSesion = $_SESSION['usuario'] ?? null;
$rol = (string) ($usuarioSesion['rol'] ?? '');
if (!$usuarioSesion || !in_array($rol, ['admin', 'asociado'], true)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'msg' => 'Acceso no autorizado']);
    exit;
}
$idUsuarioSesion = (int) ($usuarioSesion['id_usuario'] ?? $usuarioSesion['id'] ?? 0);

require_once __DIR__ . '/../../../../includes/producto_slug_helper.php';
require_once __DIR__ . '/../../../../includes/producto_caracteristicas_helper.php';
require_once __DIR__ . '/../../../includes/pagination_helper.php';

/**
 * Devuelve los id_asociado visibles para el usuario actual.
 *  - admin   : null  (sin restricción)
 *  - asociado: int[] (sus asociados activos; puede ser arreglo vacío si no tiene)
 */
function pa_asociados_visibles(PDO $pdo, string $rol, int $idUsuario): ?array {
    if ($rol === 'admin') {
        return null;
    }
    $stmt = $pdo->prepare("SELECT id_asociado FROM asociados WHERE id_usuario = ? AND estado = 'activo'");
    $stmt->execute([$idUsuario]);
    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

/**
 * Verifica si el id_asociado dado pertenece al universo permitido para el usuario.
 *  - admin: cualquier id_asociado existente y activo
 *  - asociado: sólo si está en su arreglo
 */
function pa_id_asociado_valido(PDO $pdo, string $rol, ?array $asocVisibles, int $idAsociado): bool {
    if ($idAsociado <= 0) return false;
    if ($rol === 'admin') {
        $stmt = $pdo->prepare("SELECT 1 FROM asociados WHERE id_asociado = ? AND estado = 'activo' LIMIT 1");
        $stmt->execute([$idAsociado]);
        return (bool) $stmt->fetchColumn();
    }
    return is_array($asocVisibles) && in_array($idAsociado, $asocVisibles, true);
}

/**
 * Carga el producto y devuelve su id_asociado actual o null si no existe.
 */
function pa_get_id_asociado_producto(PDO $pdo, int $idProducto): ?int {
    $stmt = $pdo->prepare("SELECT id_asociado FROM producto WHERE id_producto = ? LIMIT 1");
    $stmt->execute([$idProducto]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) return null;
    return $row['id_asociado'] !== null ? (int) $row['id_asociado'] : 0;
}

/**
 * Elimina los tres derivados WebP (base, medium, small) a partir de la ruta guardada en BD.
 */
function pa_eliminar_derivados_webp(string $uploadDir, string $urlRelativa): void {
    $fn = basename(str_replace('\\', '/', $urlRelativa));
    if ($fn === '' || !preg_match('/\.webp$/i', $fn)) {
        return;
    }
    $stem = preg_replace('/\.webp$/i', '', $fn);
    foreach (['', '_medium', '_small'] as $suf) {
        $path = $uploadDir . $stem . $suf . '.webp';
        if (is_file($path)) {
            @unlink($path);
        }
    }
}

/**
 * Procesa un archivo temporal y escribe los tres tamaños WebP en $uploadDir.
 *
 * @return string|null Ruta relativa tipo .././/img/productos/archivo.webp o null si falla
 */
function pa_procesar_imagen_upload(string $tmpPath, string $uploadDir): ?string {
    $infoImagen = @getimagesize($tmpPath);
    if (!$infoImagen) {
        return null;
    }

    $anchoOrig = $infoImagen[0];
    $altoOrig = $infoImagen[1];
    $tipoImagen = $infoImagen[2];

    $origen = null;
    switch ($tipoImagen) {
        case IMAGETYPE_JPEG: $origen = imagecreatefromjpeg($tmpPath); break;
        case IMAGETYPE_PNG:  $origen = imagecreatefrompng($tmpPath); break;
        case IMAGETYPE_WEBP: $origen = imagecreatefromwebp($tmpPath); break;
        default: return null;
    }
    if (!$origen) {
        return null;
    }

    $tamanoConfig = [
        ['ancho' => 800, 'sufijo' => ''],
        ['ancho' => 512, 'sufijo' => '_medium'],
        ['ancho' => 256, 'sufijo' => '_small'],
    ];

    $baseName = 'prod_' . time() . '_' . bin2hex(random_bytes(3));
    $urlImagen = null;

    foreach ($tamanoConfig as $conf) {
        $nuevoAncho = $conf['ancho'];
        $sufijo = $conf['sufijo'];
        if ($anchoOrig > $nuevoAncho) {
            $ratio = $anchoOrig / $nuevoAncho;
            $nuevoAlto = $altoOrig / $ratio;
        } else {
            $nuevoAncho = $anchoOrig;
            $nuevoAlto = $altoOrig;
        }

        $lienzo = imagecreatetruecolor((int) $nuevoAncho, (int) $nuevoAlto);
        $fondoBlanco = imagecolorallocate($lienzo, 255, 255, 255);
        imagefill($lienzo, 0, 0, $fondoBlanco);
        imagecopyresampled($lienzo, $origen, 0, 0, 0, 0, (int) $nuevoAncho, (int) $nuevoAlto, $anchoOrig, $altoOrig);

        $nombreArchivo = $baseName . $sufijo . '.webp';
        $rutaDestino = $uploadDir . $nombreArchivo;
        imagewebp($lienzo, $rutaDestino, 80);
        imagedestroy($lienzo);

        if ($sufijo === '') {
            $urlImagen = '.././/img/productos/' . $nombreArchivo;
        }
    }
    imagedestroy($origen);

    return $urlImagen;
}

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? $_POST['action'] ?? 'list';
$asocVisibles = pa_asociados_visibles($pdo, $rol, $idUsuarioSesion);

try {
    // =====================================================================
    // CATÁLOGOS
    // =====================================================================
    if ($action === 'get_categories') {
        $stmt = $pdo->query("SELECT id_categoria, nombre FROM categoria WHERE estado = 'activo' ORDER BY nombre ASC");
        echo json_encode(['ok' => true, 'categorias' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
        exit;
    }

    if ($action === 'get_units') {
        $stmt = $pdo->query("SELECT id_medida, descripcion, simbolo FROM unidad_medida WHERE estado = 'activo' ORDER BY descripcion ASC");
        echo json_encode(['ok' => true, 'unidades' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
        exit;
    }

    if ($action === 'get_asociados') {
        if ($rol === 'admin') {
            $stmt = $pdo->query("SELECT id_asociado, nombre_comercial, razon_social
                                   FROM asociados WHERE estado = 'activo'
                                  ORDER BY nombre_comercial ASC");
            $asociados = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } else {
            if (empty($asocVisibles)) {
                echo json_encode(['ok' => true, 'asociados' => []]);
                exit;
            }
            $ph = implode(',', array_fill(0, count($asocVisibles), '?'));
            $stmt = $pdo->prepare("SELECT id_asociado, nombre_comercial, razon_social
                                     FROM asociados
                                    WHERE estado = 'activo' AND id_asociado IN ($ph)
                                    ORDER BY nombre_comercial ASC");
            $stmt->execute($asocVisibles);
            $asociados = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
        echo json_encode(['ok' => true, 'asociados' => $asociados]);
        exit;
    }

    // =====================================================================
    // OBTENER PRODUCTO (con ownership)
    // =====================================================================
    if ($method === 'GET' && $action === 'get_product') {
        $id = (int) ($_GET['id'] ?? 0);
        if ($id <= 0) {
            echo json_encode(['ok' => false, 'msg' => 'ID inválido']);
            exit;
        }
        $sql = "SELECT p.*, c.nombre AS categoria_nombre, sc.nombre AS subcategoria_nombre,
                       um.descripcion AS unidad_nombre, a.nombre_comercial AS asociado_nombre
                  FROM producto p
                  JOIN categoria c ON c.id_categoria = p.id_categoria
                  LEFT JOIN subcategoria sc ON sc.id_subcategoria = p.id_subcategoria
                  LEFT JOIN unidad_medida um ON um.id_medida = p.id_medida
                  LEFT JOIN asociados a ON a.id_asociado = p.id_asociado
                 WHERE p.id_producto = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id' => $id]);
        $producto = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$producto) {
            echo json_encode(['ok' => false, 'msg' => 'Producto no encontrado']);
            exit;
        }

        $idAsocProd = $producto['id_asociado'] !== null ? (int) $producto['id_asociado'] : 0;
        if ($idAsocProd <= 0) {
            echo json_encode(['ok' => false, 'msg' => 'El producto no pertenece a este módulo']);
            exit;
        }
        if ($rol === 'asociado' && !in_array($idAsocProd, (array) $asocVisibles, true)) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'msg' => 'No autorizado para este producto']);
            exit;
        }

        $stmtC = $pdo->prepare(
            "SELECT id_caracteristica, titulo, titulo_ficha, tipo, obligatorio, orden
               FROM producto_caracteristica
              WHERE id_producto = :id
              ORDER BY orden ASC, id_caracteristica ASC"
        );
        $stmtC->execute([':id' => $id]);
        $caracteristicas = $stmtC->fetchAll(PDO::FETCH_ASSOC);

        $stmtO = $pdo->prepare(
            "SELECT etiqueta, precio_extra FROM producto_caracteristica_opcion
              WHERE id_caracteristica = :idc ORDER BY orden ASC, id_opcion ASC"
        );
        foreach ($caracteristicas as $k => $car) {
            $stmtO->execute([':idc' => (int) $car['id_caracteristica']]);
            $ops = [];
            foreach ($stmtO->fetchAll(PDO::FETCH_ASSOC) as $opRow) {
                $ops[] = [
                    'etiqueta' => (string) $opRow['etiqueta'],
                    'precio_extra' => round((float) ($opRow['precio_extra'] ?? 0), 2),
                ];
            }
            $caracteristicas[$k]['opciones'] = $ops;
        }

        $stmtI = $pdo->prepare(
            'SELECT id_imagen, url_imagen, orden FROM producto_imagen WHERE id_producto = :id ORDER BY orden ASC, id_imagen ASC'
        );
        $stmtI->execute([':id' => $id]);
        $imagenesExtra = $stmtI->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            'ok' => true,
            'producto' => $producto,
            'caracteristicas' => $caracteristicas,
            'imagenes_extra' => $imagenesExtra,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($method === 'GET' && $action === 'check_slug') {
        $id = (int)($_GET['id_producto'] ?? 0);
        $slugRaw = trim((string)($_GET['slug'] ?? ''));
        $slugNorm = producto_slug_normalizar($slugRaw);
        if ($slugNorm === '') {
            echo json_encode(['ok' => false, 'msg' => 'Slug inválido', 'disponible' => false, 'slug' => '']);
            exit;
        }
        $enUso = producto_slug_en_uso($pdo, $slugNorm, $id > 0 ? $id : null);
        echo json_encode([
            'ok' => true,
            'slug' => $slugNorm,
            'disponible' => !$enUso,
            'msg' => $enUso ? 'El slug ya está en uso por otro producto' : 'Slug disponible',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // =====================================================================
    // LISTAR
    // =====================================================================
    if ($method === 'GET' && $action === 'list') {
        // Asociado sin asociados activos: lista vacía sin tocar BD pesado.
        if ($rol !== 'admin' && empty($asocVisibles)) {
            echo json_encode([
                'ok' => true, 'productos' => [],
                'total' => 0, 'total_items' => 0, 'page' => 1,
                'per_page' => 15, 'limit' => 15,
                'total_pages' => 0, 'pages' => 0, 'current' => 1,
            ]);
            exit;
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

        $fNombre       = $_GET['nombre'] ?? '';
        $fCategoria    = $_GET['categoria'] ?? '';
        $fAsociado     = $_GET['id_asociado'] ?? '';
        $fEstado       = $_GET['estado'] ?? '';
        $fDestacado    = $_GET['destacado'] ?? '';
        $fImagen       = $_GET['imagen'] ?? '';
        $fStock        = $_GET['stock'] ?? '';
        $fStockExacto  = $_GET['stock_exacto'] ?? '';
        $fMinPrecio    = $_GET['min_precio'] ?? '';
        $fMaxPrecio    = $_GET['max_precio'] ?? '';
        $fConDescuento = $_GET['con_descuento'] ?? '';

        $sortCol = $_GET['sort'] ?? 'id_producto';
        $sortDir = strtoupper($_GET['dir'] ?? 'DESC');

        $allowedSorts = [
            'id_producto' => 'p.id_producto',
            'nombre'      => 'p.nombre',
            'categoria'    => 'c.nombre',
            'subcategoria' => 'sc.nombre',
            'asociado'     => 'a.nombre_comercial',
            'precio'      => 'p.precio',
            'stock'       => 'p.stock',
            'descuento'   => 'p.descuento_valor',
            'destacado'   => 'p.destacado',
            'estado'      => 'p.estado',
        ];
        if (!array_key_exists($sortCol, $allowedSorts)) {
            $sortCol = 'id_producto';
        }
        $orderBySQL = $allowedSorts[$sortCol];
        $orderDirSQL = ($sortDir === 'ASC') ? 'ASC' : 'DESC';

        // Filtro base: este módulo SIEMPRE muestra productos con asociado.
        $whereClauses = ['p.id_asociado IS NOT NULL'];
        $params = [];

        // Restricción por rol
        if ($rol !== 'admin') {
            $ph = implode(',', array_fill(0, count((array) $asocVisibles), '?'));
            $whereClauses[] = "p.id_asociado IN ($ph)";
            foreach ((array) $asocVisibles as $idA) {
                $params[] = (int) $idA;
            }
        } elseif ($fAsociado !== '' && (int) $fAsociado > 0) {
            $whereClauses[] = "p.id_asociado = ?";
            $params[] = (int) $fAsociado;
        }

        if (!empty($fNombre)) {
            $whereClauses[] = "p.nombre LIKE ?";
            $params[] = "%$fNombre%";
        }
        if (!empty($fCategoria)) {
            $whereClauses[] = "p.id_categoria = ?";
            $params[] = (int) $fCategoria;
        }
        if (!empty($fEstado)) {
            $whereClauses[] = "p.estado = ?";
            $params[] = $fEstado;
        }
        if ($fDestacado !== '') {
            $whereClauses[] = "p.destacado = ?";
            $params[] = (int) $fDestacado;
        }
        if ($fMinPrecio !== '') {
            $whereClauses[] = "p.precio >= ?";
            $params[] = (float) $fMinPrecio;
        }
        if ($fMaxPrecio !== '') {
            $whereClauses[] = "p.precio <= ?";
            $params[] = (float) $fMaxPrecio;
        }
        if ($fConDescuento === 'si') {
            $whereClauses[] = "p.descuento_tipo != 'ninguno' AND p.descuento_valor > 0";
        } elseif ($fConDescuento === 'no') {
            $whereClauses[] = "(p.descuento_tipo = 'ninguno' OR p.descuento_valor = 0)";
        }
        if ($fStock === 'con_stock') {
            $whereClauses[] = "p.stock > 0";
        } elseif ($fStock === 'sin_stock') {
            $whereClauses[] = "p.stock <= 0";
        }
        if ($fStockExacto !== '') {
            $whereClauses[] = "p.stock = ?";
            $params[] = (int) $fStockExacto;
        }
        if ($fImagen === 'con_imagen') {
            $whereClauses[] = "p.url_imagen IS NOT NULL
                              AND p.url_imagen != ''
                              AND p.url_imagen NOT LIKE '%imagen-no-disponible%'";
        } elseif ($fImagen === 'sin_imagen') {
            $whereClauses[] = "(p.url_imagen IS NULL
                                OR p.url_imagen = ''
                                OR p.url_imagen LIKE '%imagen-no-disponible%')";
        }

        $sqlWhere = ' WHERE ' . implode(' AND ', $whereClauses);

        $sqlCount = "SELECT COUNT(*)
                       FROM producto p
                       JOIN categoria c ON c.id_categoria = p.id_categoria
                       LEFT JOIN asociados a ON a.id_asociado = p.id_asociado
                      $sqlWhere";
        $stmtCount = $pdo->prepare($sqlCount);
        $stmtCount->execute($params);
        $totalRecords = (int) $stmtCount->fetchColumn();

        $meta = admin_pagination_meta($pageReq, $perPage, $totalRecords);
        $limit = $meta['per_page'];
        $offset = $meta['offset'];

        $sql = "SELECT p.*, c.nombre AS categoria_nombre, sc.nombre AS subcategoria_nombre,
                       um.descripcion AS unidad_nombre,
                       a.nombre_comercial AS asociado_nombre, a.razon_social AS asociado_razon
                  FROM producto p
                  JOIN categoria c ON c.id_categoria = p.id_categoria
                  LEFT JOIN subcategoria sc ON sc.id_subcategoria = p.id_subcategoria
                  LEFT JOIN unidad_medida um ON um.id_medida = p.id_medida
                  LEFT JOIN asociados a ON a.id_asociado = p.id_asociado
                $sqlWhere
                ORDER BY $orderBySQL $orderDirSQL
                LIMIT $limit OFFSET $offset";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $productos = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            'ok' => true,
            'productos' => $productos,
            'total' => $meta['total_items'],
            'total_items' => $meta['total_items'],
            'page' => $meta['page'],
            'per_page' => $meta['per_page'],
            'limit' => $meta['per_page'],
            'total_pages' => $meta['total_pages'],
            'pages' => $meta['total_pages'],
            'current' => $meta['page'],
        ]);
        exit;
    }

    // =====================================================================
    // GUARDAR (crear / actualizar)
    // =====================================================================
    if ($method === 'POST' && $action === 'save') {
        $id              = (int) ($_POST['id_producto'] ?? 0);
        $nombre          = trim((string) ($_POST['nombre'] ?? ''));
        $descripcion     = trim((string) ($_POST['descripcion'] ?? ''));
        $stock           = (int) ($_POST['stock'] ?? 0);
        $precio          = (float) ($_POST['precio'] ?? 0);
        $id_categoria    = (int) ($_POST['id_categoria'] ?? 0);
        $id_subcategoria = (int) ($_POST['id_subcategoria'] ?? 0);
        $id_medida       = (int) ($_POST['id_medida'] ?? 0);
        $id_interno      = trim((string) ($_POST['id_interno'] ?? ''));
        $slugInput       = trim((string) ($_POST['slug'] ?? ''));
        $destacado       = (int) ($_POST['destacado'] ?? 0);
        if ($rol === 'asociado') {
            if ($id > 0) {
                $stmtDest = $pdo->prepare('SELECT destacado FROM producto WHERE id_producto = ? LIMIT 1');
                $stmtDest->execute([$id]);
                $destacado = (int) ($stmtDest->fetchColumn() ?: 0);
            } else {
                $destacado = 0;
            }
        }
        $estado          = ($_POST['estado'] ?? '') === 'inactivo' ? 'inactivo' : 'activo';
        $descuento_tipo  = $_POST['descuento_tipo'] ?? 'ninguno';
        $descuento_valor = ($descuento_tipo === 'ninguno') ? 0.00 : (float) ($_POST['descuento_valor'] ?? 0);
        $id_asociado_in  = (int) ($_POST['id_asociado'] ?? 0);

        if ($nombre === '' || $precio < 0 || $id_categoria <= 0) {
            echo json_encode(['ok' => false, 'msg' => 'Nombre, precio y categoría son obligatorios']);
            exit;
        }

        if ($id_subcategoria > 0) {
            $stmtSubVal = $pdo->prepare(
                'SELECT id_categoria FROM subcategoria WHERE id_subcategoria = :id AND estado = \'activo\' LIMIT 1'
            );
            $stmtSubVal->execute([':id' => $id_subcategoria]);
            $subVal = $stmtSubVal->fetch(PDO::FETCH_ASSOC);
            if (!$subVal || (int) $subVal['id_categoria'] !== $id_categoria) {
                echo json_encode(['ok' => false, 'msg' => 'La subcategoría no pertenece a la categoría seleccionada']);
                exit;
            }
        }

        // ---- Resolver id_asociado por rol y operación ----
        $idAsociadoFinal = 0;
        if ($id > 0) {
            // EDICIÓN: tiene que existir y, si es asociado, ser de su lista.
            $actual = pa_get_id_asociado_producto($pdo, $id);
            if ($actual === null) {
                echo json_encode(['ok' => false, 'msg' => 'Producto no encontrado']);
                exit;
            }
            if ($actual <= 0) {
                echo json_encode(['ok' => false, 'msg' => 'El producto no pertenece a este módulo']);
                exit;
            }
            if ($rol === 'asociado') {
                if (!in_array($actual, (array) $asocVisibles, true)) {
                    http_response_code(403);
                    echo json_encode(['ok' => false, 'msg' => 'No autorizado para este producto']);
                    exit;
                }
                // Asociado no puede cambiar el id_asociado.
                $idAsociadoFinal = $actual;
            } else {
                // admin: puede cambiarlo, valida que el nuevo exista y esté activo.
                if ($id_asociado_in <= 0 || !pa_id_asociado_valido($pdo, $rol, $asocVisibles, $id_asociado_in)) {
                    echo json_encode(['ok' => false, 'msg' => 'Debe seleccionar un asociado válido']);
                    exit;
                }
                $idAsociadoFinal = $id_asociado_in;
            }
        } else {
            // CREACIÓN
            if ($rol === 'asociado') {
                if (empty($asocVisibles)) {
                    echo json_encode(['ok' => false, 'msg' => 'No tienes un asociado activo vinculado a tu usuario']);
                    exit;
                }
                $idAsociadoFinal = $id_asociado_in > 0 && in_array($id_asociado_in, $asocVisibles, true)
                    ? $id_asociado_in
                    : (int) $asocVisibles[0];
            } else {
                if ($id_asociado_in <= 0 || !pa_id_asociado_valido($pdo, $rol, $asocVisibles, $id_asociado_in)) {
                    echo json_encode(['ok' => false, 'msg' => 'Debe seleccionar un asociado válido']);
                    exit;
                }
                $idAsociadoFinal = $id_asociado_in;
            }
        }

        // ---- Características (mismo formato que productos) ----
        $caracteristicasRaw = $_POST['caracteristicas_json'] ?? '[]';
        $caracteristicasArr = json_decode($caracteristicasRaw, true);
        if (!is_array($caracteristicasArr)) {
            echo json_encode(['ok' => false, 'msg' => 'Formato de características inválido']);
            exit;
        }
        $tiposValidos = ['parrafo', 'opcion_unica', 'casillas', 'desplegable'];
        foreach ($caracteristicasArr as $bloque) {
            $tituloB = trim((string) ($bloque['titulo'] ?? ''));
            $tipoB = (string) ($bloque['tipo'] ?? '');
            if ($tituloB === '') {
                echo json_encode(['ok' => false, 'msg' => 'Cada característica debe tener un título']);
                exit;
            }
            if (!in_array($tipoB, $tiposValidos, true)) {
                echo json_encode(['ok' => false, 'msg' => 'Tipo de característica no válido']);
                exit;
            }
            if ($tipoB !== 'parrafo') {
                $ops = $bloque['opciones'] ?? [];
                if (!is_array($ops)) {
                    echo json_encode(['ok' => false, 'msg' => 'Opciones inválidas en "' . $tituloB . '"']);
                    exit;
                }
                $countOp = 0;
                foreach ($ops as $op) {
                    $norm = producto_caracteristica_opcion_normalizar($op);
                    if ($norm['etiqueta'] !== '') {
                        $countOp++;
                    }
                }
                if ($countOp < 1) {
                    echo json_encode(['ok' => false, 'msg' => '"' . $tituloB . '" requiere al menos una opción']);
                    exit;
                }
            }
        }

        // ---- Imagen principal (opcional) ----
        $urlImagen = null;
        $uploadDir = __DIR__ . '/../../../../img/productos/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }

        if (!empty($_FILES['imagen']['name'])) {
            $file = $_FILES['imagen'];
            if ($file['error'] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                    echo json_encode(['ok' => false, 'msg' => 'Formato no permitido']);
                    exit;
                }
                $nueva = pa_procesar_imagen_upload($file['tmp_name'], $uploadDir);
                if ($nueva === null) {
                    echo json_encode(['ok' => false, 'msg' => 'Archivo inválido o error al procesar imagen']);
                    exit;
                }
                if ($id > 0) {
                    $stmtPrev = $pdo->prepare('SELECT url_imagen FROM producto WHERE id_producto = :id');
                    $stmtPrev->execute([':id' => $id]);
                    $oldMain = $stmtPrev->fetchColumn();
                    if ($oldMain) {
                        pa_eliminar_derivados_webp($uploadDir, (string) $oldMain);
                    }
                }
                $urlImagen = $nueva;
            }
        }

        $pdo->beginTransaction();
        try {
            $slugFinal = '';
            if ($id > 0) {
                $stmtCurSlug = $pdo->prepare('SELECT slug FROM producto WHERE id_producto = :id LIMIT 1');
                $stmtCurSlug->execute([':id' => $id]);
                $slugActual = trim((string)($stmtCurSlug->fetchColumn() ?: ''));
                $slugBase = $slugInput !== '' ? $slugInput : ($slugActual !== '' ? $slugActual : $nombre);
                $slugFinal = producto_slug_normalizar($slugBase);
                if ($slugFinal === '') {
                    $pdo->rollBack();
                    echo json_encode(['ok' => false, 'msg' => 'El slug no es válido']);
                    exit;
                }
                if (producto_slug_en_uso($pdo, $slugFinal, $id)) {
                    $pdo->rollBack();
                    echo json_encode(['ok' => false, 'msg' => 'El slug ya está en uso por otro producto']);
                    exit;
                }

                if ($urlImagen === null) {
                    $stmt = $pdo->prepare("SELECT url_imagen FROM producto WHERE id_producto = :id");
                    $stmt->execute([':id' => $id]);
                    $urlImagen = $stmt->fetchColumn();
                }

                $sql = "UPDATE producto
                           SET nombre = :nombre, descripcion = :descripcion, stock = :stock, precio = :precio,
                               descuento_valor = :desc_val, descuento_tipo = :desc_tipo,
                               id_categoria = :id_categoria, id_subcategoria = :id_subcategoria,
                               id_medida = :id_medida, id_interno = :id_interno,
                               destacado = :destacado, slug = :slug, url_imagen = :url_imagen, estado = :estado,
                               id_asociado = :id_asociado
                         WHERE id_producto = :id";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':nombre' => $nombre, ':descripcion' => $descripcion ?: null,
                    ':stock' => $stock, ':precio' => $precio,
                    ':desc_val' => $descuento_valor, ':desc_tipo' => $descuento_tipo,
                    ':id_categoria' => $id_categoria,
                    ':id_subcategoria' => $id_subcategoria > 0 ? $id_subcategoria : null,
                    ':id_medida' => $id_medida > 0 ? $id_medida : null,
                    ':id_interno' => $id_interno,
                    ':slug' => $slugFinal,
                    ':destacado' => $destacado, ':url_imagen' => $urlImagen,
                    ':estado' => $estado,
                    ':id_asociado' => $idAsociadoFinal,
                    ':id' => $id,
                ]);
                $productId = $id;
            } else {
                $slugFinal = producto_slug_unico($pdo, $nombre, null);
                $sql = "INSERT INTO producto
                          (nombre, slug, descripcion, stock, precio, descuento_valor, descuento_tipo,
                           id_categoria, id_subcategoria, id_medida, id_interno, destacado, url_imagen, estado, id_asociado)
                        VALUES
                          (:nombre, :slug, :descripcion, :stock, :precio, :desc_val, :desc_tipo,
                           :id_categoria, :id_subcategoria, :id_medida, :id_interno, :destacado, :url_imagen, :estado, :id_asociado)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':nombre' => $nombre,
                    ':slug' => $slugFinal,
                    ':descripcion' => $descripcion ?: null,
                    ':stock' => $stock,
                    ':precio' => $precio,
                    ':desc_val' => $descuento_valor,
                    ':desc_tipo' => $descuento_tipo,
                    ':id_categoria' => $id_categoria,
                    ':id_subcategoria' => $id_subcategoria > 0 ? $id_subcategoria : null,
                    ':id_medida' => $id_medida > 0 ? $id_medida : null,
                    ':id_interno' => $id_interno,
                    ':destacado' => $destacado,
                    ':url_imagen' => $urlImagen,
                    ':estado' => $estado,
                    ':id_asociado' => $idAsociadoFinal,
                ]);
                $productId = (int) $pdo->lastInsertId();
            }

            $del = $pdo->prepare('DELETE FROM producto_caracteristica WHERE id_producto = ?');
            $del->execute([$productId]);

            $insC = $pdo->prepare(
                'INSERT INTO producto_caracteristica (id_producto, titulo, titulo_ficha, tipo, obligatorio, orden) VALUES (?,?,?,?,?,?)'
            );
            $insO = $pdo->prepare(
                'INSERT INTO producto_caracteristica_opcion (id_caracteristica, etiqueta, precio_extra, orden) VALUES (?,?,?,?)'
            );

            foreach ($caracteristicasArr as $orden => $bloque) {
                $tituloB = trim((string) $bloque['titulo']);
                $tituloFicha = trim((string) ($bloque['titulo_ficha'] ?? ''));
                $tipoB = (string) $bloque['tipo'];
                $oblig = !empty($bloque['obligatorio']) ? 1 : 0;
                $insC->execute([
                    $productId,
                    $tituloB,
                    $tituloFicha !== '' ? $tituloFicha : null,
                    $tipoB,
                    $oblig,
                    (int) $orden,
                ]);
                $idCar = (int) $pdo->lastInsertId();
                if ($tipoB !== 'parrafo') {
                    $ops = $bloque['opciones'] ?? [];
                    $oi = 0;
                    foreach ($ops as $op) {
                        $norm = producto_caracteristica_opcion_normalizar($op);
                        if ($norm['etiqueta'] === '') {
                            continue;
                        }
                        $insO->execute([$idCar, $norm['etiqueta'], $norm['precio_extra'], $oi]);
                        $oi++;
                    }
                }
            }

            $eliminarRaw = $_POST['imagenes_eliminar'] ?? '[]';
            $eliminarIds = json_decode((string) $eliminarRaw, true);
            if (is_array($eliminarIds)) {
                $stmtSelImg = $pdo->prepare(
                    'SELECT url_imagen FROM producto_imagen WHERE id_imagen = :iid AND id_producto = :pid'
                );
                $stmtDelImg = $pdo->prepare(
                    'DELETE FROM producto_imagen WHERE id_imagen = :iid AND id_producto = :pid'
                );
                foreach ($eliminarIds as $rawId) {
                    $iid = (int) $rawId;
                    if ($iid <= 0) continue;
                    $stmtSelImg->execute([':iid' => $iid, ':pid' => $productId]);
                    $rowUrl = $stmtSelImg->fetchColumn();
                    if ($rowUrl) {
                        pa_eliminar_derivados_webp($uploadDir, (string) $rowUrl);
                    }
                    $stmtDelImg->execute([':iid' => $iid, ':pid' => $productId]);
                }
            }

            if (!empty($_FILES['imagenes_extra']['name'])) {
                $extras = $_FILES['imagenes_extra'];
                $names = $extras['name'];
                if (!is_array($names)) {
                    $extras = [
                        'name'     => [$extras['name']],
                        'type'     => [$extras['type']],
                        'tmp_name' => [$extras['tmp_name']],
                        'error'    => [$extras['error']],
                        'size'     => [$extras['size']],
                    ];
                }
                $stmtMaxOrden = $pdo->prepare(
                    'SELECT COALESCE(MAX(orden), -1) FROM producto_imagen WHERE id_producto = :pid'
                );
                $stmtMaxOrden->execute([':pid' => $productId]);
                $ordenNext = (int) $stmtMaxOrden->fetchColumn() + 1;
                $insImg = $pdo->prepare(
                    'INSERT INTO producto_imagen (id_producto, orden, url_imagen) VALUES (:pid, :ord, :url)'
                );

                $nFiles = count($extras['name']);
                for ($fi = 0; $fi < $nFiles; $fi++) {
                    if (($extras['error'][$fi] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) continue;
                    $tmp = $extras['tmp_name'][$fi] ?? '';
                    if ($tmp === '' || !is_uploaded_file($tmp)) continue;
                    $ext = strtolower(pathinfo((string) $extras['name'][$fi], PATHINFO_EXTENSION));
                    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) continue;
                    $urlEx = pa_procesar_imagen_upload($tmp, $uploadDir);
                    if ($urlEx === null) continue;
                    $insImg->execute([':pid' => $productId, ':ord' => $ordenNext, ':url' => $urlEx]);
                    $ordenNext++;
                }
            }

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        echo json_encode([
            'ok' => true,
            'msg' => $id > 0 ? 'Producto actualizado' : 'Producto registrado',
            'id_producto' => $productId,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // =====================================================================
    // ELIMINAR (soft delete) — con ownership
    // =====================================================================
    if ($method === 'POST' && $action === 'delete') {
        $id = (int) ($_POST['id_producto'] ?? 0);
        if ($id <= 0) {
            echo json_encode(['ok' => false, 'msg' => 'ID inválido']);
            exit;
        }
        $idAsocProd = pa_get_id_asociado_producto($pdo, $id);
        if ($idAsocProd === null) {
            echo json_encode(['ok' => false, 'msg' => 'Producto no encontrado']);
            exit;
        }
        if ($idAsocProd <= 0) {
            echo json_encode(['ok' => false, 'msg' => 'El producto no pertenece a este módulo']);
            exit;
        }
        if ($rol === 'asociado' && !in_array($idAsocProd, (array) $asocVisibles, true)) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'msg' => 'No autorizado para este producto']);
            exit;
        }

        $stmt = $pdo->prepare("UPDATE producto SET estado = 'inactivo' WHERE id_producto = :id");
        $stmt->execute([':id' => $id]);
        echo json_encode(['ok' => true, 'msg' => 'Producto eliminado.']);
        exit;
    }

    http_response_code(400);
    echo json_encode(['ok' => false, 'msg' => 'Acción no válida']);

} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Error servidor: ' . $e->getMessage()]);
}
