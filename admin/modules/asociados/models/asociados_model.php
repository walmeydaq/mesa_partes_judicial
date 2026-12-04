<?php
declare(strict_types=1);
require_once __DIR__ . '/../../../includes/api_bootstrap.php';
admin_api_bootstrap(array (
  'auth' => 'admin',
));

if (!isset($_SESSION['usuario']) || ($_SESSION['usuario']['rol'] ?? '') !== 'admin') {
    http_response_code(403);
    echo json_encode(['ok' => false, 'msg' => 'Acceso denegado']);
    exit;
}

require_once __DIR__ . '/../../../includes/pagination_helper.php';

// ----------------------------------------------------------
// Helpers
// ----------------------------------------------------------
function asociados_null_si_vacio($v) {
    if ($v === null) return null;
    $v = trim((string)$v);
    return $v === '' ? null : $v;
}

function asociados_int_o_null($v): ?int {
    $v = asociados_null_si_vacio($v);
    return $v === null ? null : (int) $v;
}

function asociados_float_o_null($v): ?float {
    $v = asociados_null_si_vacio($v);
    if ($v === null) return null;
    $v = str_replace(',', '.', $v);
    return is_numeric($v) ? (float) $v : null;
}

/**
 * Procesa el logotipo subido y lo guarda como WebP optimizado en img/asociados/.
 * Acepta JPG, JPEG, PNG y WEBP de entrada (los convierte internamente).
 * Devuelve el nombre final o lanza Exception ante fallos.
 * Si no se envió archivo, retorna $logoActual (puede ser null).
 */
function asociados_procesar_logotipo(?string $logoActual): ?string {
    $extPermitidas  = ['jpg', 'jpeg', 'png', 'webp'];
    $mimePermitidos = ['image/jpeg', 'image/png', 'image/webp'];
    $maxAncho       = 600;

    if (empty($_FILES['logotipo']['name']) || ($_FILES['logotipo']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return $logoActual;
    }
    if ($_FILES['logotipo']['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('Fallo al subir el logotipo (código ' . (int)$_FILES['logotipo']['error'] . ')');
    }

    $tmp  = $_FILES['logotipo']['tmp_name'];
    $size = (int) ($_FILES['logotipo']['size'] ?? 0);
    if ($size <= 0 || $size > 5 * 1024 * 1024) {
        throw new Exception('El logotipo no puede superar 5 MB');
    }
    if (!is_uploaded_file($tmp)) {
        throw new Exception('Subida no válida');
    }

    $ext = strtolower(pathinfo((string)$_FILES['logotipo']['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $extPermitidas, true)) {
        throw new Exception('Formato no permitido. Usa JPG, PNG o WEBP.');
    }

    $info = @getimagesize($tmp);
    if (!$info || !in_array($info['mime'] ?? '', $mimePermitidos, true)) {
        throw new Exception('El archivo no es una imagen válida');
    }
    $anchoOrig = (int) $info[0];
    $altoOrig  = (int) $info[1];
    $tipo      = (int) $info[2];

    switch ($tipo) {
        case IMAGETYPE_JPEG: $origen = @imagecreatefromjpeg($tmp); break;
        case IMAGETYPE_PNG:  $origen = @imagecreatefrompng($tmp); break;
        case IMAGETYPE_WEBP: $origen = @imagecreatefromwebp($tmp); break;
        default: throw new Exception('Formato no soportado');
    }
    if (!$origen) {
        throw new Exception('No se pudo procesar la imagen');
    }

    if ($anchoOrig > $maxAncho) {
        $nuevoAncho = $maxAncho;
        $nuevoAlto  = (int) round($altoOrig * ($maxAncho / $anchoOrig));
    } else {
        $nuevoAncho = $anchoOrig;
        $nuevoAlto  = $altoOrig;
    }

    $lienzo = imagecreatetruecolor($nuevoAncho, $nuevoAlto);
    $fondo  = imagecolorallocate($lienzo, 255, 255, 255);
    imagefill($lienzo, 0, 0, $fondo);
    imagecopyresampled($lienzo, $origen, 0, 0, 0, 0, $nuevoAncho, $nuevoAlto, $anchoOrig, $altoOrig);

    $dir = realpath(__DIR__ . '/../../../../img/asociados');
    if ($dir === false) {
        $dir = __DIR__ . '/../../../../img/asociados';
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            imagedestroy($origen); imagedestroy($lienzo);
            throw new Exception('No se puede crear la carpeta de logotipos');
        }
    }
    $nombre  = 'asoc_' . time() . '_' . bin2hex(random_bytes(3)) . '.webp';
    $destino = rtrim($dir, "\\/") . DIRECTORY_SEPARATOR . $nombre;

    $okWrite = imagewebp($lienzo, $destino, 85);
    imagedestroy($origen);
    imagedestroy($lienzo);
    if (!$okWrite || !is_file($destino)) {
        throw new Exception('No se pudo guardar el logotipo en disco');
    }

    if (!empty($logoActual) && preg_match('/^[A-Za-z0-9._-]+\.(webp|jpg|jpeg|png)$/i', $logoActual)) {
        $anterior = rtrim($dir, "\\/") . DIRECTORY_SEPARATOR . $logoActual;
        if (is_file($anterior)) {
            @unlink($anterior);
        }
    }

    return $nombre;
}

$action = $_REQUEST['action'] ?? 'list';

try {
    if ($action === 'list') {
        $perPageAllowed = [15, 25, 50, 100];
        $requestedPer = $_GET['per_page'] ?? $_GET['limit'] ?? null;
        $perPage = admin_pagination_allowed_per_page(
            ($requestedPer !== null && $requestedPer !== '') ? (int) $requestedPer : null,
            $perPageAllowed
        );
        $pageReq = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;
        $busq    = trim((string)($_GET['busqueda'] ?? ''));

        $allowedCols = ['id_asociado', 'razon_social', 'nombre_comercial', 'porcentaje_comision', 'estado', 'estado_logistico', 'ruc'];
        $sortCol = (string) ($_GET['sort'] ?? 'id_asociado');
        $sortDir = strtoupper((string) ($_GET['dir'] ?? 'DESC'));
        if (!in_array($sortCol, $allowedCols, true)) {
            $sortCol = 'id_asociado';
        }
        if (!in_array($sortDir, ['ASC', 'DESC'], true)) {
            $sortDir = 'DESC';
        }
        $orderMap = [
            'id_asociado' => 'a.id_asociado',
            'razon_social' => 'a.razon_social',
            'nombre_comercial' => 'a.nombre_comercial',
            'porcentaje_comision' => 'a.porcentaje_comision',
            'estado' => 'a.estado',
            'estado_logistico' => 'a.estado_logistico',
            'ruc' => 'a.ruc',
        ];
        $orderBy = ($orderMap[$sortCol] ?? 'a.id_asociado') . ' ' . $sortDir;

        $where  = '1=1';
        $params = [];
        if ($busq !== '') {
            $where .= ' AND (a.razon_social LIKE :q OR a.nombre_comercial LIKE :q OR a.ruc LIKE :q OR a.whatsapp LIKE :q)';
            $params[':q'] = '%' . $busq . '%';
        }

        $stmtTot = $pdo->prepare("SELECT COUNT(*) FROM asociados a WHERE $where");
        $stmtTot->execute($params);
        $totalItems = (int) $stmtTot->fetchColumn();
        $meta = admin_pagination_meta($pageReq, $perPage, $totalItems);

        $sql = "SELECT a.*,
                       (SELECT GROUP_CONCAT(et.nombre ORDER BY et.id_envio_tipo) FROM asociados_envios ae
                          JOIN envio_tipos et ON ae.id_envio_tipo = et.id_envio_tipo
                         WHERE ae.id_asociado = a.id_asociado) AS metodos,
                       (SELECT GROUP_CONCAT(ae2.id_envio_tipo ORDER BY ae2.id_envio_tipo) FROM asociados_envios ae2
                         WHERE ae2.id_asociado = a.id_asociado) AS metodos_ids,
                       c.descripcion AS categoria_nombre,
                       u.nombres AS usuario_nombres, u.apellidos AS usuario_apellidos
                  FROM asociados a
                  LEFT JOIN asociados_categoria c ON c.id_asoc_categoria = a.id_asoc_categoria
                  LEFT JOIN usuario u ON u.id_usuario = a.id_usuario
                 WHERE $where
                 ORDER BY $orderBy
                 LIMIT " . (int) $meta['per_page'] . ' OFFSET ' . (int) $meta['offset'];
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        echo json_encode([
            'ok'          => true,
            'data'        => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'total_items' => $meta['total_items'],
            'per_page'    => $meta['per_page'],
            'page'        => $meta['page'],
            'total_pages' => $meta['total_pages'],
        ]);
        exit;
    }

    if ($action === 'save') {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['ok' => false, 'msg' => 'Método no permitido']);
            exit;
        }

        $id          = (int) ($_POST['id_asociado'] ?? 0);
        $envios      = $_POST['envios'] ?? [];
        $idUsuario   = asociados_int_o_null($_POST['id_usuario'] ?? null);
        $razon       = asociados_null_si_vacio($_POST['razon_social'] ?? '');
        $comercial   = asociados_null_si_vacio($_POST['nombre_comercial'] ?? '');
        $estado      = in_array(($_POST['estado'] ?? 'activo'), ['activo', 'inactivo'], true)
                       ? $_POST['estado'] : 'activo';
        $estadoLog   = in_array(($_POST['estado_logistico'] ?? ''), ['stand-by', 'en-ruta', 'descanso', 'offline'], true)
                       ? $_POST['estado_logistico'] : 'offline';

        if (!$idUsuario)             { echo json_encode(['ok' => false, 'msg' => 'El usuario asociado es obligatorio']); exit; }
        if ($razon === null)         { echo json_encode(['ok' => false, 'msg' => 'La razón social es obligatoria']); exit; }
        if ($comercial === null)     { echo json_encode(['ok' => false, 'msg' => 'El nombre comercial es obligatorio']); exit; }

        // Verificar que id_usuario no esté ya tomado por otro asociado.
        $stmtDup = $pdo->prepare("SELECT id_asociado FROM asociados WHERE id_usuario = ? AND id_asociado <> ? LIMIT 1");
        $stmtDup->execute([$idUsuario, $id]);
        if ($stmtDup->fetchColumn()) {
            echo json_encode(['ok' => false, 'msg' => 'Ese usuario ya está vinculado a otro asociado']);
            exit;
        }

        $logoActual = asociados_null_si_vacio($_POST['logotipo_actual'] ?? null);
        try {
            $logo = asociados_procesar_logotipo($logoActual);
        } catch (Throwable $e) {
    security_json_error($e);
}

        $bind = [
            ':id_usuario'        => $idUsuario,
            ':razon_social'      => $razon,
            ':nombre_comercial'  => $comercial,
            ':ruc'               => asociados_null_si_vacio($_POST['ruc'] ?? null),
            ':enlace_externo'    => asociados_null_si_vacio($_POST['enlace_externo'] ?? null),
            ':porcentaje_comision' => asociados_float_o_null($_POST['porcentaje_comision'] ?? 0) ?? 0,
            ':estado'            => $estado,
            ':estado_logistico'  => $estadoLog,
            ':latitud'           => asociados_float_o_null($_POST['latitud'] ?? null),
            ':longitud'          => asociados_float_o_null($_POST['longitud'] ?? null),
            ':direccion'         => asociados_null_si_vacio($_POST['direccion'] ?? null),
            ':id_departamento'   => asociados_int_o_null($_POST['id_departamento'] ?? null),
            ':id_provincia'      => asociados_int_o_null($_POST['id_provincia'] ?? null),
            ':id_distrito'       => asociados_int_o_null($_POST['id_distrito'] ?? null),
            ':facebook'          => asociados_null_si_vacio($_POST['facebook'] ?? null),
            ':tiktok'            => asociados_null_si_vacio($_POST['tiktok'] ?? null),
            ':youtube'           => asociados_null_si_vacio($_POST['youtube'] ?? null),
            ':instagram'         => asociados_null_si_vacio($_POST['instagram'] ?? null),
            ':whatsapp'          => asociados_null_si_vacio($_POST['whatsapp'] ?? null),
            ':correo'            => asociados_null_si_vacio($_POST['correo'] ?? null),
            ':detalle_negocio'   => asociados_null_si_vacio($_POST['detalle_negocio'] ?? null),
            ':id_asoc_categoria' => asociados_int_o_null($_POST['id_asoc_categoria'] ?? null),
            ':id_metodo_pago'    => asociados_int_o_null($_POST['id_metodo_pago'] ?? null),
            ':numero_metodo_pago'=> asociados_null_si_vacio($_POST['numero_metodo_pago'] ?? null),
            ':logotipo'          => $logo,
        ];

        try {
            $pdo->beginTransaction();
            if ($id > 0) {
                $bind[':id_asociado'] = $id;
                $sql = "UPDATE asociados SET
                            id_usuario = :id_usuario, razon_social = :razon_social, nombre_comercial = :nombre_comercial,
                            ruc = :ruc, direccion = :direccion, whatsapp = :whatsapp, correo = :correo,
                            detalle_negocio = :detalle_negocio, enlace_externo = :enlace_externo,
                            porcentaje_comision = :porcentaje_comision, estado = :estado, estado_logistico = :estado_logistico,
                            latitud = :latitud, longitud = :longitud,
                            id_departamento = :id_departamento, id_provincia = :id_provincia, id_distrito = :id_distrito,
                            facebook = :facebook, tiktok = :tiktok, youtube = :youtube, instagram = :instagram,
                            id_asoc_categoria = :id_asoc_categoria, id_metodo_pago = :id_metodo_pago,
                            numero_metodo_pago = :numero_metodo_pago, logotipo = :logotipo
                          WHERE id_asociado = :id_asociado";
                $pdo->prepare($sql)->execute($bind);
            } else {
                $sql = "INSERT INTO asociados (
                            id_usuario, razon_social, nombre_comercial, ruc, enlace_externo,
                            porcentaje_comision, estado, estado_logistico, latitud, longitud, direccion,
                            id_departamento, id_provincia, id_distrito,
                            facebook, tiktok, youtube, instagram, whatsapp, correo,
                            detalle_negocio, id_asoc_categoria, id_metodo_pago, numero_metodo_pago, logotipo
                        ) VALUES (
                            :id_usuario, :razon_social, :nombre_comercial, :ruc, :enlace_externo,
                            :porcentaje_comision, :estado, :estado_logistico, :latitud, :longitud, :direccion,
                            :id_departamento, :id_provincia, :id_distrito,
                            :facebook, :tiktok, :youtube, :instagram, :whatsapp, :correo,
                            :detalle_negocio, :id_asoc_categoria, :id_metodo_pago, :numero_metodo_pago, :logotipo
                        )";
                $pdo->prepare($sql)->execute($bind);
                $id = (int) $pdo->lastInsertId();
            }

            if ($id <= 0) {
                throw new Exception('No se pudo obtener el ID del asociado');
            }

            $pdo->prepare("DELETE FROM asociados_envios WHERE id_asociado = ?")->execute([$id]);
            if (!empty($envios) && is_array($envios)) {
                $stmtEnv = $pdo->prepare("INSERT INTO asociados_envios (id_asociado, id_envio_tipo) VALUES (?, ?)");
                foreach ($envios as $idTipo) {
                    $idTipo = (int) $idTipo;
                    if ($idTipo > 0) $stmtEnv->execute([$id, $idTipo]);
                }
            }
            $pdo->commit();
            echo json_encode(['ok' => true, 'msg' => 'Asociado guardado correctamente', 'id_asociado' => $id]);
        } catch (Throwable $e) {
    security_json_error($e);
}
        exit;
    }

    if ($action === 'cambiar_estado') {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['ok' => false, 'msg' => 'Método no permitido']); exit;
        }
        $id     = (int) ($_POST['id_asociado'] ?? 0);
        $estado = (string) ($_POST['estado'] ?? '');
        if ($id <= 0 || !in_array($estado, ['activo', 'inactivo'], true)) {
            echo json_encode(['ok' => false, 'msg' => 'Parámetros inválidos']); exit;
        }
        $stmt = $pdo->prepare("UPDATE asociados SET estado = ? WHERE id_asociado = ?");
        $stmt->execute([$estado, $id]);
        echo json_encode(['ok' => true, 'msg' => "Estado actualizado a $estado", 'estado' => $estado]);
        exit;
    }

    if ($action === 'eliminar') {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['ok' => false, 'msg' => 'Método no permitido']); exit;
        }
        $id = (int) ($_POST['id_asociado'] ?? 0);
        if ($id <= 0) { echo json_encode(['ok' => false, 'msg' => 'ID inválido']); exit; }

        try {
            $pdo->beginTransaction();
            $stmtLogo = $pdo->prepare("SELECT logotipo FROM asociados WHERE id_asociado = ? LIMIT 1");
            $stmtLogo->execute([$id]);
            $logo = $stmtLogo->fetchColumn();

            $pdo->prepare("DELETE FROM asociados_envios WHERE id_asociado = ?")->execute([$id]);
            $pdo->prepare("DELETE FROM asociados_horarios WHERE id_asociado = ?")->execute([$id]);
            $pdo->prepare("DELETE FROM asociados WHERE id_asociado = ?")->execute([$id]);
            $pdo->commit();

            if (!empty($logo) && preg_match('/^[A-Za-z0-9._-]+\.webp$/', (string)$logo)) {
                $ruta = realpath(__DIR__ . '/../../../../img/asociados/' . $logo);
                if ($ruta && is_file($ruta)) @unlink($ruta);
            }
            echo json_encode(['ok' => true, 'msg' => 'Asociado eliminado']);
        } catch (Throwable $e) {
    security_json_error($e);
}
        exit;
    }

    if ($action === 'get_maestros') {
        $idUsuarioActual = (int) ($_GET['editando'] ?? 0);
        $sqlUsers = "SELECT id_usuario, nombres, apellidos, dni FROM usuario
                      WHERE estado = 'activo' AND rol = 'asociado'
                        AND (id_usuario NOT IN (SELECT id_usuario FROM asociados)" .
                       ($idUsuarioActual > 0 ? " OR id_usuario = :idu" : '') . ")
                      ORDER BY nombres ASC";
        $stmt = $pdo->prepare($sqlUsers);
        if ($idUsuarioActual > 0) $stmt->bindValue(':idu', $idUsuarioActual, PDO::PARAM_INT);
        $stmt->execute();
        $usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $categorias    = $pdo->query("SELECT id_asoc_categoria, descripcion FROM asociados_categoria ORDER BY descripcion ASC")->fetchAll(PDO::FETCH_ASSOC);
        $metodos       = $pdo->query("SELECT id_metodo_pago, nombre FROM metodos_pago ORDER BY nombre ASC")->fetchAll(PDO::FETCH_ASSOC);
        $envios        = $pdo->query("SELECT id_envio_tipo, nombre FROM envio_tipos WHERE estado = 'activo' ORDER BY minutos_envio ASC")->fetchAll(PDO::FETCH_ASSOC);
        $departamentos = $pdo->query("SELECT id_departamento, nombre FROM departamentos ORDER BY nombre ASC")->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            'ok'            => true,
            'usuarios'      => $usuarios,
            'categorias'    => $categorias,
            'metodos'       => $metodos,
            'envios'        => $envios,
            'departamentos' => $departamentos,
        ]);
        exit;
    }

    if ($action === 'get_provincias') {
        $idDep = (int) ($_GET['id_dep'] ?? 0);
        if ($idDep <= 0) { echo json_encode(['ok' => true, 'data' => []]); exit; }
        $stmt = $pdo->prepare("SELECT id_provincia, nombre FROM provincias WHERE id_departamento = ? ORDER BY nombre ASC");
        $stmt->execute([$idDep]);
        echo json_encode(['ok' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
        exit;
    }

    if ($action === 'get_distritos') {
        $idProv = (int) ($_GET['id_prov'] ?? 0);
        if ($idProv <= 0) { echo json_encode(['ok' => true, 'data' => []]); exit; }
        $stmt = $pdo->prepare("SELECT id_distrito, nombre FROM distritos WHERE id_provincia = ? ORDER BY nombre ASC");
        $stmt->execute([$idProv]);
        echo json_encode(['ok' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
        exit;
    }

    echo json_encode(['ok' => false, 'msg' => 'Acción no válida']);
} catch (Throwable $e) {
    security_json_error($e);
}
