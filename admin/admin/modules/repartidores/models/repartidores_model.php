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
function repartidores_null_si_vacio($v) {
    if ($v === null) return null;
    $v = trim((string) $v);
    return $v === '' ? null : $v;
}

function repartidores_int_o_null($v): ?int {
    $v = repartidores_null_si_vacio($v);
    return $v === null ? null : (int) $v;
}

function repartidores_float_o_null($v): ?float {
    $v = repartidores_null_si_vacio($v);
    if ($v === null) return null;
    $v = str_replace(',', '.', $v);
    return is_numeric($v) ? (float) $v : null;
}

function repartidores_dir_img(): string {
    $dir = realpath(__DIR__ . '/../../../../img/repartidores');
    if ($dir === false) {
        $dir = __DIR__ . '/../../../../img/repartidores';
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new Exception('No se puede crear la carpeta img/repartidores');
        }
    }
    return rtrim($dir, "\\/");
}

/**
 * Procesa un único archivo subido ($_FILES[$campo]) y lo guarda como WebP en img/repartidores.
 * Devuelve el nombre final (solo el archivo) o null si no se subió nada.
 * Si $previo se entrega, lo borra del disco al reemplazar.
 */
function repartidores_procesar_imagen(string $campo, int $idRepartidor, ?string $previo = null): ?string {
    if (empty($_FILES[$campo]['name']) || ($_FILES[$campo]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (($_FILES[$campo]['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        throw new Exception("Fallo al subir '$campo' (código " . (int) $_FILES[$campo]['error'] . ')');
    }

    $tmp  = $_FILES[$campo]['tmp_name'];
    $size = (int) ($_FILES[$campo]['size'] ?? 0);
    if ($size <= 0 || $size > 5 * 1024 * 1024) {
        throw new Exception("El archivo '$campo' no puede superar 5 MB");
    }
    if (!is_uploaded_file($tmp)) {
        throw new Exception('Subida no válida');
    }

    $extPermitidas  = ['jpg', 'jpeg', 'png', 'webp'];
    $mimePermitidos = ['image/jpeg', 'image/png', 'image/webp'];
    $maxLado        = 1000;

    $ext = strtolower(pathinfo((string) $_FILES[$campo]['name'], PATHINFO_EXTENSION));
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

    $nuevoAncho = $anchoOrig;
    $nuevoAlto  = $altoOrig;
    if ($anchoOrig > $maxLado || $altoOrig > $maxLado) {
        if ($anchoOrig >= $altoOrig) {
            $nuevoAncho = $maxLado;
            $nuevoAlto  = (int) round($altoOrig * ($maxLado / $anchoOrig));
        } else {
            $nuevoAlto  = $maxLado;
            $nuevoAncho = (int) round($anchoOrig * ($maxLado / $altoOrig));
        }
    }

    $lienzo = imagecreatetruecolor($nuevoAncho, $nuevoAlto);
    imagealphablending($lienzo, false);
    imagesavealpha($lienzo, true);
    $trans = imagecolorallocatealpha($lienzo, 255, 255, 255, 127);
    imagefilledrectangle($lienzo, 0, 0, $nuevoAncho, $nuevoAlto, $trans);
    imagecopyresampled($lienzo, $origen, 0, 0, 0, 0, $nuevoAncho, $nuevoAlto, $anchoOrig, $altoOrig);

    $dir     = repartidores_dir_img();
    $nombre  = 'repa_' . $idRepartidor . '_' . time() . '_' . bin2hex(random_bytes(3)) . '.webp';
    $destino = $dir . DIRECTORY_SEPARATOR . $nombre;

    $ok = imagewebp($lienzo, $destino, 85);
    imagedestroy($origen);
    imagedestroy($lienzo);
    if (!$ok || !is_file($destino)) {
        throw new Exception('No se pudo guardar la imagen en disco');
    }

    repartidores_borrar_archivo($previo);
    return $nombre;
}

function repartidores_borrar_archivo(?string $nombre): void {
    if (empty($nombre)) return;
    if (!preg_match('/^[A-Za-z0-9._-]+\.(webp|jpg|jpeg|png)$/i', $nombre)) return;
    try {
        $dir  = repartidores_dir_img();
        $ruta = $dir . DIRECTORY_SEPARATOR . $nombre;
        if (is_file($ruta)) @unlink($ruta);
    } catch (Throwable $e) {
        // silencioso: no romper el flujo por un archivo huérfano
    }
}

function repartidores_siguiente_estado(string $actual): string {
    // Ciclo: en_proceso -> activo -> inactivo -> en_proceso
    $ciclo = ['en_proceso' => 'activo', 'activo' => 'inactivo', 'inactivo' => 'en_proceso'];
    return $ciclo[$actual] ?? 'en_proceso';
}

// ----------------------------------------------------------
// Router
// ----------------------------------------------------------
$action = $_REQUEST['action'] ?? 'list';

try {
    // ------------------------------------------------------
    // LIST
    // ------------------------------------------------------
    if ($action === 'list') {
        $perPageAllowed = [15, 25, 50, 100];
        $requestedPer = $_GET['per_page'] ?? $_GET['limit'] ?? null;
        $perPage = admin_pagination_allowed_per_page(
            ($requestedPer !== null && $requestedPer !== '') ? (int) $requestedPer : null,
            $perPageAllowed
        );
        $pageReq = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;

        $sortCol = (string) ($_GET['sort'] ?? 'id_repartidor');
        $sortDir = strtoupper((string) ($_GET['dir'] ?? 'DESC'));
        $allowedSorts = [
            'id_repartidor' => 'r.id_repartidor',
            'nombre_u' => 'nombre_u',
            'vehiculo_nombre' => 'v.nombre',
            'placa' => 'r.placa',
            'porcentaje_comision' => 'r.porcentaje_comision',
            'estado_logistico' => 'r.estado_logistico',
            'estado' => 'r.estado',
        ];
        if (!array_key_exists($sortCol, $allowedSorts)) {
            $sortCol = 'id_repartidor';
        }
        $orderColSql = $allowedSorts[$sortCol];
        if ($sortDir !== 'ASC' && $sortDir !== 'DESC') {
            $sortDir = 'DESC';
        }

        $where = ['1=1'];
        $params = [];
        $busq = trim((string) ($_GET['busqueda'] ?? ''));
        if ($busq !== '') {
            $where[] = "(CONCAT(u.nombres, ' ', u.apellidos) LIKE :q OR r.placa LIKE :q OR u.dni LIKE :q)";
            $params[':q'] = '%' . $busq . '%';
        }
        $estadoFiltro = trim((string) ($_GET['estado'] ?? ''));
        if (in_array($estadoFiltro, ['activo', 'inactivo', 'en_proceso'], true)) {
            $where[] = 'r.estado = :estado';
            $params[':estado'] = $estadoFiltro;
        }
        $estadoLogFiltro = trim((string) ($_GET['estado_logistico'] ?? ''));
        if (in_array($estadoLogFiltro, ['offline', 'stand-by', 'en-ruta', 'descanso'], true)) {
            $where[] = 'r.estado_logistico = :elog';
            $params[':elog'] = $estadoLogFiltro;
        }
        $idVehFiltro = (int) ($_GET['id_vehiculo'] ?? 0);
        if ($idVehFiltro > 0) {
            $where[] = 'r.id_vehiculo = :idv';
            $params[':idv'] = $idVehFiltro;
        }
        $whereSql = ' WHERE ' . implode(' AND ', $where);

        $countSql = "SELECT COUNT(*) FROM repartidores r
                     JOIN usuario u ON r.id_usuario = u.id_usuario
                     LEFT JOIN vehiculos v ON v.id_vehiculo = r.id_vehiculo{$whereSql}";
        $stmtCount = $pdo->prepare($countSql);
        $stmtCount->execute($params);
        $totalItems = (int) $stmtCount->fetchColumn();
        $meta = admin_pagination_meta($pageReq, $perPage, $totalItems);

        $sql = "SELECT r.id_repartidor, r.id_usuario, r.id_vehiculo, r.placa, r.color_vehiculo,
                       r.porcentaje_comision, r.foto_personal, r.foto_licencia, r.foto_soat,
                       r.soat_vence, r.estado_logistico, r.estado,
                       CONCAT(u.nombres, ' ', u.apellidos) AS nombre_u,
                       u.dni AS usuario_dni,
                       v.nombre AS vehiculo_nombre, v.slug AS vehiculo_slug,
                       (SELECT COUNT(*) FROM repartidores_fotos_vehiculo f
                          WHERE f.id_repartidor = r.id_repartidor) AS fotos_vehiculo_count
                  FROM repartidores r
                  JOIN usuario   u ON r.id_usuario  = u.id_usuario
                  LEFT JOIN vehiculos v ON v.id_vehiculo = r.id_vehiculo
                 {$whereSql}
                 ORDER BY {$orderColSql} {$sortDir}, r.id_repartidor DESC
                 LIMIT " . (int) $meta['per_page'] . ' OFFSET ' . (int) $meta['offset'];
        $stmtList = $pdo->prepare($sql);
        $stmtList->execute($params);
        echo json_encode([
            'ok' => true,
            'data' => $stmtList->fetchAll(PDO::FETCH_ASSOC),
            'total_items' => $meta['total_items'],
            'per_page' => $meta['per_page'],
            'page' => $meta['page'],
            'total_pages' => $meta['total_pages'],
            'pages' => $meta['total_pages'],
            'current' => $meta['page'],
        ]);
        exit;
    }

    // ------------------------------------------------------
    // GET_USUARIOS (rol=repartidor, no tomados, salvo el actual)
    // ------------------------------------------------------
    if ($action === 'get_usuarios') {
        $idActual = (int) ($_GET['editando'] ?? 0);
        $sql = "SELECT u.id_usuario, u.nombres, u.apellidos, u.dni
                  FROM usuario u
                 WHERE u.rol = 'repartidor' AND u.estado = 'activo'
                   AND (u.id_usuario NOT IN (SELECT id_usuario FROM repartidores WHERE id_usuario IS NOT NULL)"
                  . ($idActual > 0 ? " OR u.id_usuario = :idu" : '') . ")
                 ORDER BY u.nombres ASC, u.apellidos ASC";
        $stmt = $pdo->prepare($sql);
        if ($idActual > 0) $stmt->bindValue(':idu', $idActual, PDO::PARAM_INT);
        $stmt->execute();
        echo json_encode(['ok' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
        exit;
    }

    // ------------------------------------------------------
    // GET_VEHICULOS (catálogo)
    // ------------------------------------------------------
    if ($action === 'get_vehiculos') {
        $stmt = $pdo->query("SELECT id_vehiculo, nombre, slug, descripcion
                               FROM vehiculos
                              WHERE estado='activo'
                              ORDER BY nombre ASC");
        echo json_encode(['ok' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
        exit;
    }

    // ------------------------------------------------------
    // GET_FOTOS_VEHICULO (galería de un repartidor)
    // ------------------------------------------------------
    if ($action === 'get_fotos_vehiculo') {
        $id = (int) ($_GET['id_repartidor'] ?? 0);
        if ($id <= 0) { echo json_encode(['ok' => true, 'data' => []]); exit; }
        $stmt = $pdo->prepare("SELECT id_foto, url_imagen, orden
                                 FROM repartidores_fotos_vehiculo
                                WHERE id_repartidor = ?
                                ORDER BY orden ASC, id_foto ASC");
        $stmt->execute([$id]);
        echo json_encode(['ok' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
        exit;
    }

    // ------------------------------------------------------
    // SAVE (multipart)
    // ------------------------------------------------------
    if ($action === 'save') {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['ok' => false, 'msg' => 'Método no permitido']);
            exit;
        }

        $id            = (int) ($_POST['id_repartidor'] ?? 0);
        $idUsuario     = repartidores_int_o_null($_POST['id_usuario'] ?? null);
        $idVehiculo    = repartidores_int_o_null($_POST['id_vehiculo'] ?? null);
        $placa         = repartidores_null_si_vacio($_POST['placa'] ?? null);
        $color         = repartidores_null_si_vacio($_POST['color_vehiculo'] ?? null);
        $comision      = repartidores_float_o_null($_POST['porcentaje_comision'] ?? 0) ?? 0.0;
        $soatVence     = repartidores_null_si_vacio($_POST['soat_vence'] ?? null);
        $estadoLog     = in_array(($_POST['estado_logistico'] ?? ''), ['stand-by', 'en-ruta', 'descanso', 'offline'], true)
                         ? $_POST['estado_logistico'] : 'offline';
        $estado        = in_array(($_POST['estado'] ?? ''), ['activo', 'inactivo', 'en_proceso'], true)
                         ? $_POST['estado'] : 'activo';
        $fotosBorrar   = $_POST['fotos_eliminadas'] ?? [];

        if (!$idUsuario) {
            echo json_encode(['ok' => false, 'msg' => 'Debe vincular un usuario']);
            exit;
        }
        if (!$idVehiculo) {
            echo json_encode(['ok' => false, 'msg' => 'Debe seleccionar un vehículo']);
            exit;
        }

        $stmtV = $pdo->prepare("SELECT 1 FROM vehiculos WHERE id_vehiculo = ? AND estado='activo'");
        $stmtV->execute([$idVehiculo]);
        if (!$stmtV->fetchColumn()) {
            echo json_encode(['ok' => false, 'msg' => 'Vehículo no válido o inactivo']);
            exit;
        }

        $stmtDup = $pdo->prepare("SELECT id_repartidor FROM repartidores WHERE id_usuario = ? AND id_repartidor <> ? LIMIT 1");
        $stmtDup->execute([$idUsuario, $id]);
        if ($stmtDup->fetchColumn()) {
            echo json_encode(['ok' => false, 'msg' => 'Ese usuario ya está vinculado a otro repartidor']);
            exit;
        }

        try {
            $pdo->beginTransaction();

            $bindBase = [
                ':id_u'  => $idUsuario,
                ':veh'   => $idVehiculo,
                ':pla'   => $placa,
                ':col'   => $color,
                ':com'   => $comision,
                ':soat'  => $soatVence,
                ':elog'  => $estadoLog,
                ':est'   => $estado,
            ];

            if ($id > 0) {
                $sql = "UPDATE repartidores
                           SET id_usuario = :id_u, id_vehiculo = :veh, placa = :pla,
                               color_vehiculo = :col,
                               porcentaje_comision = :com, soat_vence = :soat,
                               estado_logistico = :elog, estado = :est
                         WHERE id_repartidor = :id";
                $bindBase[':id'] = $id;
                $pdo->prepare($sql)->execute($bindBase);
            } else {
                $sql = "INSERT INTO repartidores
                            (id_usuario, id_vehiculo, placa, color_vehiculo, porcentaje_comision,
                             soat_vence, estado_logistico, estado)
                        VALUES (:id_u, :veh, :pla, :col, :com, :soat, :elog, :est)";
                $pdo->prepare($sql)->execute($bindBase);
                $id = (int) $pdo->lastInsertId();
            }
            if ($id <= 0) throw new Exception('No se pudo obtener el ID del repartidor');

            // Recuperar fotos actuales para reemplazo seguro
            $stmtAct = $pdo->prepare("SELECT foto_personal, foto_licencia, foto_soat FROM repartidores WHERE id_repartidor = ?");
            $stmtAct->execute([$id]);
            $rowAct = $stmtAct->fetch(PDO::FETCH_ASSOC) ?: [];
            $fpAct  = $rowAct['foto_personal']  ?? null;
            $flAct  = $rowAct['foto_licencia']  ?? null;
            $fsAct  = $rowAct['foto_soat']      ?? null;

            // Foto personal
            $nuevoFp = repartidores_procesar_imagen('foto_personal', $id, $fpAct);
            if ($nuevoFp !== null) {
                $pdo->prepare("UPDATE repartidores SET foto_personal = ? WHERE id_repartidor = ?")
                    ->execute([$nuevoFp, $id]);
            }

            // Foto licencia
            $nuevoFl = repartidores_procesar_imagen('foto_licencia', $id, $flAct);
            if ($nuevoFl !== null) {
                $pdo->prepare("UPDATE repartidores SET foto_licencia = ? WHERE id_repartidor = ?")
                    ->execute([$nuevoFl, $id]);
            }

            // Foto SOAT
            $nuevoFs = repartidores_procesar_imagen('foto_soat', $id, $fsAct);
            if ($nuevoFs !== null) {
                $pdo->prepare("UPDATE repartidores SET foto_soat = ? WHERE id_repartidor = ?")
                    ->execute([$nuevoFs, $id]);
            }

            // Galería: eliminar marcadas
            if (is_array($fotosBorrar) && !empty($fotosBorrar)) {
                $ids = array_values(array_filter(array_map('intval', $fotosBorrar), static fn($v) => $v > 0));
                if (!empty($ids)) {
                    $placeholders = implode(',', array_fill(0, count($ids), '?'));
                    $args = array_merge($ids, [$id]);
                    $stmtSel = $pdo->prepare("SELECT url_imagen FROM repartidores_fotos_vehiculo
                                                WHERE id_foto IN ($placeholders) AND id_repartidor = ?");
                    $stmtSel->execute($args);
                    $urls = $stmtSel->fetchAll(PDO::FETCH_COLUMN);
                    $stmtDel = $pdo->prepare("DELETE FROM repartidores_fotos_vehiculo
                                                WHERE id_foto IN ($placeholders) AND id_repartidor = ?");
                    $stmtDel->execute($args);
                    foreach ($urls as $u) repartidores_borrar_archivo($u);
                }
            }

            // Galería: nuevas
            if (!empty($_FILES['galeria_vehiculo']) && is_array($_FILES['galeria_vehiculo']['name'])) {
                $stmtMax = $pdo->prepare("SELECT COALESCE(MAX(orden), 0) FROM repartidores_fotos_vehiculo WHERE id_repartidor = ?");
                $stmtMax->execute([$id]);
                $orden = (int) $stmtMax->fetchColumn();

                $stmtIns = $pdo->prepare("INSERT INTO repartidores_fotos_vehiculo (id_repartidor, url_imagen, orden)
                                          VALUES (?, ?, ?)");
                $total = count($_FILES['galeria_vehiculo']['name']);
                for ($i = 0; $i < $total; $i++) {
                    if (($_FILES['galeria_vehiculo']['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
                    // Reconstruir un $_FILES virtual para reutilizar el helper
                    $_FILES['__g'] = [
                        'name'     => $_FILES['galeria_vehiculo']['name'][$i],
                        'type'     => $_FILES['galeria_vehiculo']['type'][$i] ?? '',
                        'tmp_name' => $_FILES['galeria_vehiculo']['tmp_name'][$i] ?? '',
                        'error'    => $_FILES['galeria_vehiculo']['error'][$i] ?? UPLOAD_ERR_OK,
                        'size'     => $_FILES['galeria_vehiculo']['size'][$i] ?? 0,
                    ];
                    $nombre = repartidores_procesar_imagen('__g', $id, null);
                    unset($_FILES['__g']);
                    if ($nombre !== null) {
                        $orden++;
                        $stmtIns->execute([$id, $nombre, $orden]);
                    }
                }
            }

            $pdo->commit();
            echo json_encode(['ok' => true, 'msg' => 'Repartidor guardado correctamente', 'id_repartidor' => $id]);
        } catch (Throwable $e) {
    security_json_error($e);
}
        exit;
    }

    // ------------------------------------------------------
    // CAMBIAR_ESTADO (ciclo activo -> en_proceso -> inactivo -> activo)
    // ------------------------------------------------------
    if ($action === 'cambiar_estado') {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['ok' => false, 'msg' => 'Método no permitido']); exit;
        }
        $id = (int) ($_POST['id_repartidor'] ?? 0);
        if ($id <= 0) { echo json_encode(['ok' => false, 'msg' => 'ID inválido']); exit; }

        $stmt = $pdo->prepare("SELECT estado FROM repartidores WHERE id_repartidor = ? LIMIT 1");
        $stmt->execute([$id]);
        $actual = (string) ($stmt->fetchColumn() ?: 'activo');
        $nuevo  = repartidores_siguiente_estado($actual);

        $pdo->prepare("UPDATE repartidores SET estado = ? WHERE id_repartidor = ?")
            ->execute([$nuevo, $id]);
        echo json_encode(['ok' => true, 'msg' => "Estado actualizado a $nuevo", 'estado' => $nuevo]);
        exit;
    }

    // ------------------------------------------------------
    // ELIMINAR (borra fotos físicas y cascada por FK)
    // ------------------------------------------------------
    if ($action === 'eliminar') {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['ok' => false, 'msg' => 'Método no permitido']); exit;
        }
        $id = (int) ($_POST['id_repartidor'] ?? 0);
        if ($id <= 0) { echo json_encode(['ok' => false, 'msg' => 'ID inválido']); exit; }

        try {
            $pdo->beginTransaction();

            $stmtPer = $pdo->prepare("SELECT foto_personal, foto_licencia, foto_soat FROM repartidores WHERE id_repartidor = ?");
            $stmtPer->execute([$id]);
            $row = $stmtPer->fetch(PDO::FETCH_ASSOC) ?: [];

            $stmtGal = $pdo->prepare("SELECT url_imagen FROM repartidores_fotos_vehiculo WHERE id_repartidor = ?");
            $stmtGal->execute([$id]);
            $urlsGal = $stmtGal->fetchAll(PDO::FETCH_COLUMN);

            $pdo->prepare('DELETE FROM repartidores_horarios WHERE id_repartidor = ?')->execute([$id]);
            $pdo->prepare("DELETE FROM repartidores WHERE id_repartidor = ?")->execute([$id]);
            $pdo->commit();

            repartidores_borrar_archivo($row['foto_personal'] ?? null);
            repartidores_borrar_archivo($row['foto_licencia'] ?? null);
            repartidores_borrar_archivo($row['foto_soat'] ?? null);
            foreach ($urlsGal as $u) repartidores_borrar_archivo($u);

            echo json_encode(['ok' => true, 'msg' => 'Repartidor eliminado']);
        } catch (Throwable $e) {
    security_json_error($e);
}
        exit;
    }

    echo json_encode(['ok' => false, 'msg' => 'Acción no válida']);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => $e->getMessage()]);
}
