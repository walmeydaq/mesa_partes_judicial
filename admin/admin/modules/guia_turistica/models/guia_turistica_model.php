<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../includes/api_bootstrap.php';
require_once __DIR__ . '/../../../../includes/image_upload_helper.php';
require_once __DIR__ . '/../../../../includes/guia_turistica_helper.php';
require_once __DIR__ . '/../../../../includes/guia_card_helper.php';

require_once __DIR__ . '/../../../includes/pagination_helper.php';

admin_api_bootstrap(['auth' => 'admin']);
$pdo = $GLOBALS['pdo'];
$action = (string) ($_GET['action'] ?? $_POST['action'] ?? 'listar');

function guia_model_punto_existe(PDO $pdo, int $id): bool
{
    if ($id <= 0) {
        return false;
    }
    $st = $pdo->prepare('SELECT 1 FROM guia_punto WHERE id_punto = ? LIMIT 1');
    $st->execute([$id]);
    return (bool) $st->fetchColumn();
}

function guia_model_procesar_archivo(array $file, string $prefix, string $relDir): string
{
    return guia_procesar_archivo($file, $prefix, $relDir);
}

try {
    if ($action === 'listar') {
        $sortCol = (string) ($_GET['sort'] ?? 'orden');
        $sortDir = strtoupper((string) ($_GET['dir'] ?? 'ASC'));
        $allowedSorts = [
            'id_punto' => 'gp.id_punto',
            'nombre' => 'gp.nombre',
            'tipo' => 'gp.tipo',
            'orden' => 'gp.orden',
            'estado' => 'gp.estado',
            'visitas' => 'gp.visitas',
        ];
        if (!array_key_exists($sortCol, $allowedSorts)) {
            $sortCol = 'orden';
        }
        $orderColSql = $allowedSorts[$sortCol];
        if ($sortDir !== 'ASC' && $sortDir !== 'DESC') {
            $sortDir = 'ASC';
        }

        $perPage = admin_pagination_allowed_per_page(
            isset($_GET['per_page']) && $_GET['per_page'] !== '' ? (int) $_GET['per_page'] : null,
            [15, 25, 50, 100]
        );
        $pageReq = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;
        $q = trim((string) ($_GET['q'] ?? ''));
        $estado = trim((string) ($_GET['estado'] ?? ''));
        $tipo = trim((string) ($_GET['tipo'] ?? ''));

        $where = [];
        $params = [];
        if ($q !== '') {
            $where[] = '(gp.nombre LIKE ? OR gp.slug LIKE ?)';
            $params[] = '%' . $q . '%';
            $params[] = '%' . $q . '%';
        }
        if ($estado !== '' && in_array($estado, ['activo', 'inactivo'], true)) {
            $where[] = 'gp.estado = ?';
            $params[] = $estado;
        }
        if ($tipo !== '' && guia_tipo_es_valido($tipo)) {
            $where[] = 'gp.tipo = ?';
            $params[] = $tipo;
        }

        $sqlWhere = $where !== [] ? ' WHERE ' . implode(' AND ', $where) : '';
        $stCount = $pdo->prepare('SELECT COUNT(*) FROM guia_punto gp' . $sqlWhere);
        $stCount->execute($params);
        $totalItems = (int) $stCount->fetchColumn();
        $meta = admin_pagination_meta($pageReq, $perPage, $totalItems);

        $sql = 'SELECT gp.*, u.nombres AS gestor_nombres, u.apellidos AS gestor_apellidos, u.email AS gestor_email
                FROM guia_punto gp
                LEFT JOIN usuario u ON u.id_usuario = gp.id_usuario' . $sqlWhere
            . ' ORDER BY ' . $orderColSql . ' ' . $sortDir . ', gp.id_punto ASC LIMIT '
            . (int) $meta['per_page'] . ' OFFSET ' . (int) $meta['offset'];
        $st = $pdo->prepare($sql);
        $st->execute($params);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as &$row) {
            $row['url_imagen_publica'] = guia_imagen_url($row['url_imagen'] ?? null);
            $row['tipo_label'] = guia_tipo_label((string) ($row['tipo'] ?? 'turismo'));
            $gestor = trim((string) (($row['gestor_nombres'] ?? '') . ' ' . ($row['gestor_apellidos'] ?? '')));
            if ($gestor === '' && !empty($row['gestor_email'])) {
                $gestor = (string) $row['gestor_email'];
            }
            $row['gestor_label'] = $gestor;
        }
        unset($row);

        echo json_encode([
            'ok' => true,
            'data' => $rows,
            'total_items' => $meta['total_items'],
            'per_page' => $meta['per_page'],
            'page' => $meta['page'],
            'total_pages' => $meta['total_pages'],
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'buscar_usuario') {
        $q = trim((string) ($_GET['q'] ?? ''));
        $incluirId = max(0, (int) ($_GET['incluir'] ?? 0));
        $sql = "SELECT id_usuario, nombres, apellidos, email, estado
                FROM usuario
                WHERE estado = 'activo'";
        $params = [];
        if ($q !== '') {
            $sql .= ' AND (nombres LIKE :q OR apellidos LIKE :q OR email LIKE :q)';
            $params[':q'] = '%' . $q . '%';
        }
        if ($incluirId > 0) {
            $sql .= ' OR id_usuario = :incluir';
            $params[':incluir'] = $incluirId;
        }
        $sql .= ' ORDER BY nombres ASC, apellidos ASC, email ASC LIMIT 30';
        $st = $pdo->prepare($sql);
        $st->execute($params);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
        foreach ($rows as &$row) {
            $nombre = trim((string) (($row['nombres'] ?? '') . ' ' . ($row['apellidos'] ?? '')));
            $row['label'] = $nombre !== '' ? $nombre . ' (' . ($row['email'] ?? '') . ')' : (string) ($row['email'] ?? '');
        }
        unset($row);
        echo json_encode(['ok' => true, 'data' => $rows], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'obtener') {
        $id = (int) ($_GET['id_punto'] ?? 0);
        if (!guia_model_punto_existe($pdo, $id)) {
            throw new RuntimeException('Punto no encontrado');
        }
        $st = $pdo->prepare(
            'SELECT gp.*, u.nombres AS gestor_nombres, u.apellidos AS gestor_apellidos, u.email AS gestor_email
             FROM guia_punto gp
             LEFT JOIN usuario u ON u.id_usuario = gp.id_usuario
             WHERE gp.id_punto = ? LIMIT 1'
        );
        $st->execute([$id]);
        $row = $st->fetch(PDO::FETCH_ASSOC) ?: [];
        $row['url_imagen_publica'] = guia_imagen_url($row['url_imagen'] ?? null);
        $gestor = trim((string) (($row['gestor_nombres'] ?? '') . ' ' . ($row['gestor_apellidos'] ?? '')));
        if ($gestor === '' && !empty($row['gestor_email'])) {
            $gestor = (string) $row['gestor_email'];
        }
        $row['gestor_label'] = $gestor;
        echo json_encode(['ok' => true, 'data' => $row], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'move_orden' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $idPunto = (int) ($_POST['id_punto'] ?? 0);
        $direction = strtolower(trim((string) ($_POST['direction'] ?? '')));
        $q = trim((string) ($_POST['q'] ?? ''));
        $estado = trim((string) ($_POST['estado'] ?? ''));
        $tipo = trim((string) ($_POST['tipo'] ?? ''));

        if ($idPunto <= 0 || !in_array($direction, ['up', 'down'], true)) {
            throw new RuntimeException('Solicitud de orden inválida.');
        }

        $where = [];
        $params = [];
        if ($q !== '') {
            $where[] = '(gp.nombre LIKE ? OR gp.slug LIKE ?)';
            $params[] = '%' . $q . '%';
            $params[] = '%' . $q . '%';
        }
        if ($estado !== '' && in_array($estado, ['activo', 'inactivo'], true)) {
            $where[] = 'gp.estado = ?';
            $params[] = $estado;
        }
        if ($tipo !== '' && guia_tipo_es_valido($tipo)) {
            $where[] = 'gp.tipo = ?';
            $params[] = $tipo;
        }
        $sqlWhere = $where !== [] ? ' WHERE ' . implode(' AND ', $where) : '';

        $stList = $pdo->prepare(
            'SELECT gp.id_punto, gp.orden FROM guia_punto gp' . $sqlWhere . ' ORDER BY gp.orden ASC, gp.id_punto ASC'
        );
        $stList->execute($params);
        $rows = $stList->fetchAll(PDO::FETCH_ASSOC);

        $index = null;
        foreach ($rows as $i => $row) {
            if ((int) $row['id_punto'] === $idPunto) {
                $index = $i;
                break;
            }
        }
        if ($index === null) {
            throw new RuntimeException('Punto no encontrado en el listado actual.');
        }

        $swapIndex = $direction === 'up' ? $index - 1 : $index + 1;
        if ($swapIndex < 0 || $swapIndex >= count($rows)) {
            echo json_encode(['ok' => false, 'msg' => 'No se puede mover más en esa dirección.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $current = $rows[$index];
        $neighbor = $rows[$swapIndex];
        $pdo->beginTransaction();
        $stSwap = $pdo->prepare('UPDATE guia_punto SET orden = ? WHERE id_punto = ?');
        $stSwap->execute([(int) $neighbor['orden'], (int) $current['id_punto']]);
        $stSwap->execute([(int) $current['orden'], (int) $neighbor['id_punto']]);
        $pdo->commit();

        echo json_encode(['ok' => true, 'msg' => 'Orden actualizado.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'guardar' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $id = (int) ($_POST['id_punto'] ?? 0);
        $nombre = trim((string) ($_POST['nombre'] ?? ''));
        if ($nombre === '') {
            throw new RuntimeException('El nombre es obligatorio');
        }
        $slug = trim((string) ($_POST['slug'] ?? ''));
        if ($slug === '') {
            $slug = guia_slugify($nombre);
        } else {
            $slug = guia_slugify($slug);
        }
        $tipo = (string) ($_POST['tipo'] ?? 'turismo');
        if (!guia_tipo_es_valido($tipo)) {
            $tipo = 'turismo';
        }
        $descripcion = trim((string) ($_POST['descripcion'] ?? '')) ?: null;
        $urlMaps360Raw = trim((string) ($_POST['url_maps_360'] ?? ''));
        $urlMaps360 = null;
        if ($urlMaps360Raw !== '') {
            $urlMaps360 = guia_maps_360_normalizar($urlMaps360Raw);
            if ($urlMaps360 === null) {
                throw new RuntimeException('El enlace de Google Maps 360° no es válido');
            }
            if (guia_maps_360_embed_url($urlMaps360) === null) {
                throw new RuntimeException('No se pudo interpretar la vista 360°. Usa un enlace de Street View o «Compartir» de Google Maps.');
            }
        }
        $latitud = (float) ($_POST['latitud'] ?? 0);
        $longitud = (float) ($_POST['longitud'] ?? 0);
        $orden = (int) ($_POST['orden'] ?? 0);
        $estado = (string) ($_POST['estado'] ?? 'activo');
        if (!in_array($estado, ['activo', 'inactivo'], true)) {
            $estado = 'activo';
        }
        $idUsuarioGestor = (int) ($_POST['id_usuario'] ?? 0);
        $idUsuarioGestor = $idUsuarioGestor > 0 ? $idUsuarioGestor : null;
        if ($idUsuarioGestor !== null) {
            $stUsu = $pdo->prepare("SELECT id_usuario FROM usuario WHERE id_usuario = ? AND estado = 'activo' LIMIT 1");
            $stUsu->execute([$idUsuarioGestor]);
            if (!$stUsu->fetchColumn()) {
                throw new RuntimeException('Usuario gestor no válido o inactivo');
            }
        }

        $stSlug = $pdo->prepare('SELECT id_punto FROM guia_punto WHERE slug = ? AND id_punto <> ? LIMIT 1');
        $stSlug->execute([$slug, $id]);
        if ($stSlug->fetchColumn()) {
            throw new RuntimeException('El slug ya está en uso');
        }

        if ($id > 0) {
            if (!guia_model_punto_existe($pdo, $id)) {
                throw new RuntimeException('Punto no encontrado');
            }
            $pdo->prepare(
                'UPDATE guia_punto SET nombre=?, slug=?, tipo=?, descripcion=?, url_maps_360=?, latitud=?, longitud=?, orden=?, estado=?, id_usuario=? WHERE id_punto=?'
            )->execute([$nombre, $slug, $tipo, $descripcion, $urlMaps360, $latitud, $longitud, $orden, $estado, $idUsuarioGestor, $id]);
            guia_punto_asegurar_codigo_asociacion($pdo, $id);
        } else {
            $codigoNuevo = guia_codigo_asociacion_generar($pdo);
            $pdo->prepare(
                'INSERT INTO guia_punto (nombre, slug, tipo, descripcion, url_maps_360, latitud, longitud, orden, estado, id_usuario, codigo_asociacion) VALUES (?,?,?,?,?,?,?,?,?,?,?)'
            )->execute([$nombre, $slug, $tipo, $descripcion, $urlMaps360, $latitud, $longitud, $orden, $estado, $idUsuarioGestor, $codigoNuevo]);
            $id = (int) $pdo->lastInsertId();
        }

        $codigoAsociacion = guia_punto_asegurar_codigo_asociacion($pdo, $id);

        if (!function_exists('cache_invalidate_guia_listar')) {
            require_once __DIR__ . '/../../../../includes/cache_helper.php';
        }
        cache_invalidate_guia_listar();

        echo json_encode([
            'ok' => true,
            'msg' => 'Punto guardado',
            'id_punto' => $id,
            'slug' => $slug,
            'codigo_asociacion' => $codigoAsociacion,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'regenerar_codigo' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $id = (int) ($_POST['id_punto'] ?? 0);
        if (!guia_model_punto_existe($pdo, $id)) {
            throw new RuntimeException('Punto no encontrado');
        }
        $codigoNuevo = guia_codigo_asociacion_generar($pdo);
        $pdo->prepare('UPDATE guia_punto SET codigo_asociacion = ? WHERE id_punto = ?')
            ->execute([$codigoNuevo, $id]);
        echo json_encode([
            'ok' => true,
            'msg' => 'Código regenerado',
            'codigo_asociacion' => $codigoNuevo,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'enviar_invitacion' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        require_once __DIR__ . '/../../../../includes/guia_asociacion_email_helper.php';
        require_once __DIR__ . '/../../../../includes/security_helper.php';

        if (!security_rate_limit('guia_admin_invitacion', 20, 600)) {
            echo json_encode([
                'ok' => false,
                'msg' => 'Demasiados envíos. Espera unos minutos e inténtalo de nuevo.',
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $id = (int) ($_POST['id_punto'] ?? 0);
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        if ($id <= 0 || !guia_model_punto_existe($pdo, $id)) {
            throw new RuntimeException('Punto no encontrado');
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email, 'UTF-8') > 255) {
            echo json_encode(['ok' => false, 'msg' => 'Ingresa un correo electrónico válido.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $st = $pdo->prepare(
            'SELECT id_punto, nombre, slug, tipo, descripcion, estado, id_usuario, codigo_asociacion
             FROM guia_punto WHERE id_punto = ? LIMIT 1'
        );
        $st->execute([$id]);
        $punto = $st->fetch(PDO::FETCH_ASSOC);
        if (!$punto) {
            throw new RuntimeException('Punto no encontrado');
        }
        if ((string) ($punto['estado'] ?? '') !== 'activo') {
            echo json_encode(['ok' => false, 'msg' => 'Solo se pueden enviar invitaciones de puntos activos.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        if ((int) ($punto['id_usuario'] ?? 0) > 0) {
            echo json_encode(['ok' => false, 'msg' => 'Este punto ya tiene un gestor asociado.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        global $webConfig;
        $envio = guia_email_enviar_invitacion_asociacion(
            $pdo,
            $punto,
            $email,
            is_array($webConfig ?? null) ? $webConfig : null
        );
        echo json_encode([
            'ok' => !empty($envio['ok']),
            'msg' => (string) ($envio['msg'] ?? 'No se pudo enviar la invitación.'),
            'codigo_asociacion' => guia_punto_asegurar_codigo_asociacion($pdo, $id),
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'imagen_subir' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $id = (int) ($_POST['id_punto'] ?? 0);
        if (!guia_model_punto_existe($pdo, $id)) {
            throw new RuntimeException('Punto no encontrado');
        }
        if (empty($_FILES['imagen']['name'])) {
            throw new RuntimeException('No se recibió imagen');
        }
        $stPrev = $pdo->prepare('SELECT url_imagen FROM guia_punto WHERE id_punto = ? LIMIT 1');
        $stPrev->execute([$id]);
        $prev = (string) ($stPrev->fetchColumn() ?: '');
        $url = guia_model_procesar_archivo($_FILES['imagen'], 'guia_main_', guia_imagen_dir() . '/');
        $pdo->prepare('UPDATE guia_punto SET url_imagen = ? WHERE id_punto = ?')->execute([$url, $id]);
        if ($prev !== '' && $prev !== $url) {
            guia_eliminar_imagen($prev);
        }
        if (!function_exists('cache_invalidate_guia_listar')) {
            require_once __DIR__ . '/../../../../includes/cache_helper.php';
        }
        cache_invalidate_guia_listar();
        echo json_encode([
            'ok' => true,
            'msg' => 'Imagen principal actualizada',
            'url_imagen' => $url,
            'url_imagen_publica' => guia_imagen_url($url),
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'imagen_eliminar' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $id = (int) ($_POST['id_punto'] ?? 0);
        if (!guia_model_punto_existe($pdo, $id)) {
            throw new RuntimeException('Punto no encontrado');
        }
        $st = $pdo->prepare('SELECT url_imagen FROM guia_punto WHERE id_punto = ? LIMIT 1');
        $st->execute([$id]);
        $prev = (string) ($st->fetchColumn() ?: '');
        $pdo->prepare('UPDATE guia_punto SET url_imagen = NULL WHERE id_punto = ?')->execute([$id]);
        guia_eliminar_imagen($prev);
        echo json_encode(['ok' => true, 'msg' => 'Imagen principal eliminada'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'galeria_listar') {
        $id = (int) ($_GET['id_punto'] ?? 0);
        if (!guia_model_punto_existe($pdo, $id)) {
            throw new RuntimeException('Punto no encontrado');
        }
        $data = guia_punto_galeria_listar($pdo, $id, false);
        echo json_encode(['ok' => true, 'data' => $data], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'galeria_subir' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $id = (int) ($_POST['id_punto'] ?? 0);
        if (!guia_model_punto_existe($pdo, $id)) {
            throw new RuntimeException('Punto no encontrado');
        }
        if (empty($_FILES['galeria']['name'])) {
            throw new RuntimeException('No se recibieron imágenes');
        }
        if (!is_array($_FILES['galeria']['name'])) {
            $_FILES['galeria'] = [
                'name' => [$_FILES['galeria']['name']],
                'type' => [$_FILES['galeria']['type']],
                'tmp_name' => [$_FILES['galeria']['tmp_name']],
                'error' => [$_FILES['galeria']['error']],
                'size' => [$_FILES['galeria']['size']],
            ];
        }
        $stOrd = $pdo->prepare('SELECT COALESCE(MAX(orden), 0) FROM guia_punto_galeria WHERE id_punto = ?');
        $stOrd->execute([$id]);
        $orden = (int) $stOrd->fetchColumn();
        $insertados = 0;
        $total = count($_FILES['galeria']['name']);
        for ($i = 0; $i < $total; $i++) {
            if (($_FILES['galeria']['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $file = [
                'name' => $_FILES['galeria']['name'][$i],
                'type' => $_FILES['galeria']['type'][$i],
                'tmp_name' => $_FILES['galeria']['tmp_name'][$i],
                'error' => $_FILES['galeria']['error'][$i],
                'size' => $_FILES['galeria']['size'][$i],
            ];
            $url = guia_model_procesar_archivo($file, 'guia_gal_', guia_galeria_dir() . '/');
            $orden++;
            $pdo->prepare(
                'INSERT INTO guia_punto_galeria (id_punto, url_imagen, orden, estado) VALUES (?,?,?,?)'
            )->execute([$id, $url, $orden, 'activo']);
            $insertados++;
        }
        if ($insertados === 0) {
            throw new RuntimeException('No se pudo procesar ninguna imagen');
        }
        guia_punto_touch_actualizacion($pdo, $id);
        echo json_encode(['ok' => true, 'msg' => 'Imágenes agregadas', 'insertados' => $insertados], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'galeria_eliminar' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $idGal = (int) ($_POST['id_galeria'] ?? 0);
        $id = (int) ($_POST['id_punto'] ?? 0);
        if ($idGal <= 0 || !guia_model_punto_existe($pdo, $id)) {
            throw new RuntimeException('Datos de galería inválidos');
        }
        $st = $pdo->prepare('SELECT url_imagen FROM guia_punto_galeria WHERE id_galeria = ? AND id_punto = ? LIMIT 1');
        $st->execute([$idGal, $id]);
        $url = $st->fetchColumn();
        if (!$url) {
            throw new RuntimeException('Imagen no encontrada');
        }
        $pdo->prepare('DELETE FROM guia_punto_galeria WHERE id_galeria = ? AND id_punto = ?')->execute([$idGal, $id]);
        guia_eliminar_imagen((string) $url);
        guia_punto_touch_actualizacion($pdo, $id);
        echo json_encode(['ok' => true, 'msg' => 'Imagen eliminada'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'video_listar') {
        $id = (int) ($_GET['id_punto'] ?? 0);
        if (!guia_model_punto_existe($pdo, $id)) {
            throw new RuntimeException('Punto no encontrado');
        }
        $st = $pdo->prepare('SELECT * FROM guia_punto WHERE id_punto = ? LIMIT 1');
        $st->execute([$id]);
        $rowPunto = $st->fetch(PDO::FETCH_ASSOC) ?: [];
        $data = guia_punto_videos_admin_listar($pdo, $id, $rowPunto, false);
        echo json_encode(['ok' => true, 'data' => $data], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'video_agregar' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $id = (int) ($_POST['id_punto'] ?? 0);
        if (!guia_model_punto_existe($pdo, $id)) {
            throw new RuntimeException('Punto no encontrado');
        }
        $urlRaw = trim((string) ($_POST['url_youtube'] ?? ''));
        $data = guia_punto_video_agregar($pdo, $id, $urlRaw);
        if (!function_exists('cache_invalidate_guia_listar')) {
            require_once __DIR__ . '/../../../../includes/cache_helper.php';
        }
        cache_invalidate_guia_listar();
        echo json_encode([
            'ok' => true,
            'msg' => 'Video agregado',
            'data' => $data,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'video_eliminar' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $idVideo = (int) ($_POST['id_video'] ?? 0);
        $id = (int) ($_POST['id_punto'] ?? 0);
        if ($id <= 0 || !guia_model_punto_existe($pdo, $id)) {
            throw new RuntimeException('Datos de video inválidos');
        }
        guia_punto_video_eliminar($pdo, $id, $idVideo);
        if (!function_exists('cache_invalidate_guia_listar')) {
            require_once __DIR__ . '/../../../../includes/cache_helper.php';
        }
        cache_invalidate_guia_listar();
        echo json_encode(['ok' => true, 'msg' => 'Video eliminado'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    admin_api_deny(400, 'Acción no válida');
} catch (Throwable $e) {
    admin_api_deny(400, $e->getMessage());
}
