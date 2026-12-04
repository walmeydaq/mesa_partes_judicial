<?php
declare(strict_types=1);
require_once __DIR__ . '/../../../includes/api_bootstrap.php';
admin_api_bootstrap(['auth' => 'admin']);
require_once __DIR__ . '/../../../includes/pagination_helper.php';
require_once __DIR__ . '/../../../../includes/directorio_horario_helper.php';
require_once __DIR__ . '/../../../../includes/directorio_plan_helper.php';
require_once __DIR__ . '/../../../../includes/directorio_catalogo_helper.php';
require_once __DIR__ . '/../../../../includes/directorio_social_helper.php';
require_once __DIR__ . '/../../../../includes/cache_helper.php';

require_once __DIR__ . '/../../../../includes/directorio_afiliado_persist_helper.php';
require_once __DIR__ . '/../../../../includes/directorio_afiliado_delete_helper.php';
require_once __DIR__ . '/../../../../includes/directorio_busqueda_internet_helper.php';
require_once __DIR__ . '/../../../../includes/directorio_rubro_grupo_helper.php';

function afiliados_invalidar_cache_publico(): void
{
    directorio_afiliado_persist_invalidar_cache();
}

$pdo = $GLOBALS['pdo'];
$action = $_GET['action'] ?? $_POST['action'] ?? 'listar';

function afiliados_post_str(string $key, ?string $default = null): ?string
{
    if (!array_key_exists($key, $_POST)) {
        return $default;
    }
    $v = trim((string) $_POST[$key]);
    return $v === '' ? $default : $v;
}

function afiliados_post_int(string $key, int $default = 0): int
{
    if (!array_key_exists($key, $_POST)) {
        return $default;
    }
    $v = trim((string) $_POST[$key]);
    if ($v === '') {
        return $default;
    }
    return (int) $v;
}

function afiliados_post_float_null(string $key): ?float
{
    if (!array_key_exists($key, $_POST)) {
        return null;
    }
    $v = trim((string) $_POST[$key]);
    return $v === '' ? null : (float) $v;
}

function afiliados_plan_features(PDO $pdo, int $idPlan): array
{
    return directorio_afiliado_persist_plan_features($pdo, $idPlan);
}

function afiliados_plan_max_fotos(PDO $pdo, int $idPlan): int
{
    return directorio_afiliado_persist_plan_max_fotos($pdo, $idPlan);
}

function afiliados_afiliado_id_plan(PDO $pdo, int $idAfiliado): int
{
    $st = $pdo->prepare('SELECT id_plan FROM directorio_afiliados WHERE id_afiliado = ? LIMIT 1');
    $st->execute([$idAfiliado]);
    return max(1, (int) ($st->fetchColumn() ?: 1));
}

function afiliados_procesar_imagen(string $field, ?string $actual, string $prefix): ?string
{
    return directorio_afiliado_persist_procesar_imagen($field, $actual, $prefix);
}

function afiliados_dias_validos(): array
{
    return directorio_afiliado_persist_dias_validos();
}

function afiliados_afiliado_existe(PDO $pdo, int $idAfiliado): bool
{
    if ($idAfiliado <= 0) {
        return false;
    }
    $st = $pdo->prepare('SELECT 1 FROM directorio_afiliados WHERE id_afiliado = ? LIMIT 1');
    $st->execute([$idAfiliado]);
    return (bool) $st->fetchColumn();
}

function afiliados_procesar_galeria_archivo(array $file, string $prefix): string
{
    return directorio_afiliado_persist_procesar_galeria_archivo($file, $prefix);
}

function afiliados_eliminar_archivo_galeria(?string $url): void
{
    directorio_afiliado_persist_eliminar_archivo_galeria($url);
}

try {
    if ($action === 'listar') {
        $busqueda = trim((string) ($_GET['busqueda'] ?? ''));
        $estado = trim((string) ($_GET['estado'] ?? ''));
        $sortCol = trim((string) ($_GET['sort'] ?? 'id_afiliado'));
        $sortDir = strtoupper((string) ($_GET['dir'] ?? 'DESC'));
        $allowedSorts = [
            'id_afiliado' => 'a.id_afiliado',
            'nombre_comercial' => 'a.nombre_comercial',
            'fecha_actualizacion' => 'a.fecha_actualizacion',
            'fecha_registro' => 'a.fecha_registro',
            'estado' => 'a.estado',
        ];
        if (!array_key_exists($sortCol, $allowedSorts)) {
            $sortCol = 'id_afiliado';
        }
        if ($sortDir !== 'ASC' && $sortDir !== 'DESC') {
            $sortDir = 'DESC';
        }
        $orderSql = $allowedSorts[$sortCol] . ' ' . $sortDir;
        $per = admin_pagination_allowed_per_page(isset($_GET['per_page']) ? (int) $_GET['per_page'] : null);
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $where = [directorio_afiliado_sql_solo_oficiales('a')]; $params = [];
        if ($busqueda !== '') {
            $where[] = '(a.nombre_comercial LIKE :q OR a.slug LIKE :q OR a.correo LIKE :q)';
            $params[':q'] = '%' . $busqueda . '%';
        }
        if ($estado !== '') {
            $where[] = 'a.estado = :estado';
            $params[':estado'] = $estado;
        }
        $whereSql = ' WHERE ' . implode(' AND ', $where);
        $countSt = $pdo->prepare('SELECT COUNT(*) FROM directorio_afiliados a' . $whereSql);
        $countSt->execute($params);
        $meta = admin_pagination_meta($page, $per, (int) $countSt->fetchColumn());
        $listSelect = str_replace(
            'p.caracteristicas_json',
            "p.caracteristicas_json,\n            u.nombres AS usuario_nombres,\n            u.apellidos AS usuario_apellidos,\n            u.email AS usuario_email",
            directorio_afiliado_select_base()
        );
        $sql = $listSelect
            . ' LEFT JOIN usuario u ON u.id_usuario = a.id_usuario'
            . $whereSql
            . ' ORDER BY ' . $orderSql . ' LIMIT :lim OFFSET :off';
        $st = $pdo->prepare($sql);
        foreach ($params as $k => $v) {
            $st->bindValue($k, $v);
        }
        $st->bindValue(':lim', $meta['per_page'], PDO::PARAM_INT);
        $st->bindValue(':off', $meta['offset'], PDO::PARAM_INT);
        $st->execute();
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as &$row) {
            $row['usuario_nombre'] = trim((string) (($row['usuario_nombres'] ?? '') . ' ' . ($row['usuario_apellidos'] ?? '')));
            if ($row['usuario_nombre'] === '' && !empty($row['usuario_email'])) {
                $row['usuario_nombre'] = (string) $row['usuario_email'];
            }
            $row['fecha_actualizacion_fmt'] = portal_format_fecha_actualizacion($row['fecha_actualizacion'] ?? null, true);
        }
        unset($row);
        echo json_encode(['ok' => true, 'data' => $rows, 'pagination' => $meta], JSON_UNESCAPED_UNICODE);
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

    if ($action === 'usuarios_opciones') {
        $incluirId = max(0, (int) ($_GET['incluir'] ?? 0));
        $sql = "SELECT id_usuario, nombres, apellidos, email, dni, estado
                FROM usuario
                WHERE estado = 'activo'";
        $params = [];
        if ($incluirId > 0) {
            $sql .= ' OR id_usuario = :incluir';
            $params[':incluir'] = $incluirId;
        }
        $sql .= ' ORDER BY nombres ASC, apellidos ASC, email ASC LIMIT 500';
        $st = $pdo->prepare($sql);
        $st->execute($params);
        echo json_encode(['ok' => true, 'data' => $st->fetchAll(PDO::FETCH_ASSOC)], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'check_slug') {
        $id = (int) ($_GET['id_afiliado'] ?? 0);
        $slugRaw = trim((string) ($_GET['slug'] ?? ''));
        $slug = directorio_slugify($slugRaw);
        if ($slug === '') {
            echo json_encode(['ok' => false, 'disponible' => false, 'slug' => '', 'msg' => 'Slug inválido'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        if (directorio_afiliado_slug_reservado($slug)) {
            echo json_encode([
                'ok' => true,
                'disponible' => false,
                'slug' => $slug,
                'msg' => 'El slug está reservado por el sistema',
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $enUso = directorio_afiliado_slug_en_uso($pdo, $slug, $id > 0 ? $id : null);
        echo json_encode([
            'ok' => true,
            'disponible' => !$enUso,
            'slug' => $slug,
            'msg' => $enUso ? 'El slug ya está en uso por otro afiliado' : 'Slug disponible',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'listar_rubros') {
        $st = $pdo->query(
            "SELECT id_rubro, nombre FROM directorio_rubro
             WHERE estado = 'activo'
             ORDER BY nombre ASC"
        );
        echo json_encode(['ok' => true, 'items' => $st->fetchAll(PDO::FETCH_ASSOC)], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'crear_rubro_rapido' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $nombre = trim((string) (afiliados_post_str('nombre', '') ?? ''));
        $nombre = $nombre !== '' ? mb_substr($nombre, 0, 80) : '';
        if ($nombre === '') {
            throw new Exception('El nombre del rubro es obligatorio');
        }

        $stEx = $pdo->prepare(
            'SELECT id_rubro, nombre, estado FROM directorio_rubro
             WHERE LOWER(TRIM(nombre)) = LOWER(?) LIMIT 1'
        );
        $stEx->execute([$nombre]);
        $existente = $stEx->fetch(PDO::FETCH_ASSOC);
        if ($existente) {
            $idEx = (int) $existente['id_rubro'];
            if ((string) ($existente['estado'] ?? '') !== 'activo') {
                $pdo->prepare("UPDATE directorio_rubro SET estado = 'activo' WHERE id_rubro = ?")->execute([$idEx]);
            }
            directorio_grupos_rubros_invalidar_cache();
            echo json_encode([
                'ok' => true,
                'id_rubro' => $idEx,
                'nombre' => (string) $existente['nombre'],
                'existente' => true,
                'msg' => 'Se seleccionó un rubro que ya existía',
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $idGrupo = directorio_grupo_rubro_id_otros($pdo);
        if ($idGrupo <= 0) {
            $idGrupo = (int) ($pdo->query(
                "SELECT id_grupo FROM directorio_rubro_grupo WHERE estado = 'activo' ORDER BY orden ASC, id_grupo ASC LIMIT 1"
            )->fetchColumn() ?: 0);
        }
        if ($idGrupo <= 0) {
            throw new Exception('No hay un grupo de rubros. Cree uno en Rubros del directorio.');
        }

        $slugBase = directorio_slugify($nombre);
        if ($slugBase === '') {
            $slugBase = 'rubro';
        }
        $slug = $slugBase;
        $n = 1;
        $stSlug = $pdo->prepare('SELECT 1 FROM directorio_rubro WHERE slug = ? LIMIT 1');
        while (true) {
            $stSlug->execute([$slug]);
            if (!$stSlug->fetchColumn()) {
                break;
            }
            $n++;
            $slug = $slugBase . '-' . $n;
        }

        $orden = (int) ($pdo->query('SELECT COALESCE(MAX(orden), 0) + 1 FROM directorio_rubro')->fetchColumn() ?: 1);
        $pdo->prepare(
            'INSERT INTO directorio_rubro (nombre, slug, icono, orden, estado, id_grupo, mostrar_portada)
             VALUES (?, ?, ?, ?, ?, ?, 0)'
        )->execute([$nombre, $slug, 'fa-store', $orden, 'activo', $idGrupo]);
        $idNuevo = (int) $pdo->lastInsertId();
        directorio_grupos_rubros_invalidar_cache();
        echo json_encode([
            'ok' => true,
            'id_rubro' => $idNuevo,
            'nombre' => $nombre,
            'existente' => false,
            'msg' => 'Rubro creado',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'obtener') {
        $id = (int) ($_GET['id'] ?? 0);
        $obtenerSelect = str_replace(
            'p.caracteristicas_json',
            "p.caracteristicas_json,\n            u.nombres AS usuario_nombres,\n            u.apellidos AS usuario_apellidos,\n            u.email AS usuario_email",
            directorio_afiliado_select_base()
        );
        $st = $pdo->prepare(
            $obtenerSelect
            . ' LEFT JOIN usuario u ON u.id_usuario = a.id_usuario WHERE a.id_afiliado = ?'
        );
        $st->execute([$id]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if (!$row) admin_api_deny(404, 'No encontrado');
        $nombre = trim((string) (($row['usuario_nombres'] ?? '') . ' ' . ($row['usuario_apellidos'] ?? '')));
        $row['usuario_label'] = $nombre !== ''
            ? $nombre . ' (' . ($row['usuario_email'] ?? '') . ')'
            : (string) ($row['usuario_email'] ?? '');
        directorio_catalogo_config_asegurar($pdo, $id);
        $cfg = directorio_catalogo_config_obtener($pdo, $id);
        $row['catalogo_activo'] = (int) ($cfg['catalogo_activo'] ?? 0);
        $planFeatures = afiliados_plan_features($pdo, (int) ($row['id_plan'] ?? 0));
        $row['plan_catalogo'] = !empty($planFeatures['catalogo']) ? 1 : 0;
        echo json_encode(['ok' => true, 'data' => $row], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'guardar') {
        $idGuardar = (int) ($_POST['id_afiliado'] ?? 0);
        if ($idGuardar > 0) {
            $stOri = $pdo->prepare('SELECT origen_listado FROM directorio_afiliados WHERE id_afiliado = ? LIMIT 1');
            $stOri->execute([$idGuardar]);
            if ((string) ($stOri->fetchColumn() ?: '') === 'busqueda_internet') {
                throw new Exception('Este registro se edita desde Búsqueda Internet');
            }
        }
        $result = directorio_afiliado_persist_guardar($pdo, ['modo_cuenta' => false]);
        echo json_encode(['ok' => true, 'msg' => $result['msg'], 'id_afiliado' => $result['id_afiliado']], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'guardar_busqueda_internet' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $result = directorio_bi_guardar($pdo);
        echo json_encode(['ok' => true, 'msg' => $result['msg'], 'id_afiliado' => $result['id_afiliado']], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'horarios_listar') {
        $idAf = (int) ($_GET['id_afiliado'] ?? 0);
        if (!afiliados_afiliado_existe($pdo, $idAf)) {
            throw new Exception('Afiliado no encontrado');
        }
        $st = $pdo->prepare(
            "SELECT id_horario, id_afiliado, dia_semana, hora_inicio, hora_fin, estado
             FROM directorio_afiliado_horarios
             WHERE id_afiliado = ?
             ORDER BY FIELD(dia_semana, 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'), hora_inicio ASC"
        );
        $st->execute([$idAf]);
        echo json_encode(['ok' => true, 'data' => $st->fetchAll(PDO::FETCH_ASSOC)], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'horario_guardar') {
        $idHor = afiliados_post_int('id_horario', 0);
        $idAf = afiliados_post_int('id_afiliado', 0);
        if (!afiliados_afiliado_existe($pdo, $idAf)) {
            throw new Exception('Afiliado no encontrado');
        }
        $dia = afiliados_post_str('dia_semana', '') ?? '';
        if (!in_array($dia, afiliados_dias_validos(), true)) {
            throw new Exception('Día de la semana no válido');
        }
        $inicio = afiliados_post_str('hora_inicio', '') ?? '';
        $fin = afiliados_post_str('hora_fin', '') ?? '';
        if ($inicio === '' || $fin === '') {
            throw new Exception('Horario incompleto');
        }
        if ($inicio >= $fin) {
            throw new Exception('La hora de inicio debe ser menor que la hora de fin');
        }
        $estado = afiliados_post_str('estado', 'activo') ?? 'activo';
        if (!in_array($estado, ['activo', 'inactivo'], true)) {
            $estado = 'activo';
        }
        if ($idHor > 0) {
            $chk = $pdo->prepare('SELECT id_afiliado FROM directorio_afiliado_horarios WHERE id_horario = ? LIMIT 1');
            $chk->execute([$idHor]);
            if ((int) ($chk->fetchColumn() ?: 0) !== $idAf) {
                throw new Exception('Horario no pertenece al afiliado');
            }
            $pdo->prepare(
                'UPDATE directorio_afiliado_horarios SET dia_semana=?, hora_inicio=?, hora_fin=?, estado=? WHERE id_horario=?'
            )->execute([$dia, $inicio, $fin, $estado, $idHor]);
        } else {
            $pdo->prepare(
                'INSERT INTO directorio_afiliado_horarios (id_afiliado, dia_semana, hora_inicio, hora_fin, estado) VALUES (?,?,?,?,?)'
            )->execute([$idAf, $dia, $inicio, $fin, $estado]);
        }
        directorio_afiliado_touch_actualizacion($pdo, $idAf);
        afiliados_invalidar_cache_publico();
        echo json_encode(['ok' => true, 'msg' => 'Horario guardado correctamente'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'horario_eliminar') {
        $idHor = afiliados_post_int('id_horario', 0);
        $idAf = afiliados_post_int('id_afiliado', 0);
        if ($idHor <= 0 || !afiliados_afiliado_existe($pdo, $idAf)) {
            throw new Exception('Datos de horario inválidos');
        }
        $pdo->prepare('DELETE FROM directorio_afiliado_horarios WHERE id_horario = ? AND id_afiliado = ?')->execute([$idHor, $idAf]);
        directorio_afiliado_touch_actualizacion($pdo, $idAf);
        afiliados_invalidar_cache_publico();
        echo json_encode(['ok' => true, 'msg' => 'Horario eliminado'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'galeria_listar') {
        $idAf = (int) ($_GET['id_afiliado'] ?? 0);
        if (!afiliados_afiliado_existe($pdo, $idAf)) {
            throw new Exception('Afiliado no encontrado');
        }
        $st = $pdo->prepare(
            'SELECT id_galeria, url_imagen, orden, estado FROM directorio_afiliado_galeria
             WHERE id_afiliado = ? AND estado = \'activo\'
             ORDER BY orden ASC, id_galeria ASC'
        );
        $st->execute([$idAf]);
        echo json_encode(['ok' => true, 'data' => $st->fetchAll(PDO::FETCH_ASSOC)], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'galeria_subir') {
        $idAf = afiliados_post_int('id_afiliado', 0);
        if (!afiliados_afiliado_existe($pdo, $idAf)) {
            throw new Exception('Afiliado no encontrado');
        }
        $idPlan = afiliados_afiliado_id_plan($pdo, $idAf);
        $planFeatures = afiliados_plan_features($pdo, $idPlan);
        if (empty($planFeatures['galeria'])) {
            throw new Exception('El plan del afiliado no incluye galería de fotos');
        }
        $maxFotos = afiliados_plan_max_fotos($pdo, $idPlan);
        $stCount = $pdo->prepare("SELECT COUNT(*) FROM directorio_afiliado_galeria WHERE id_afiliado = ? AND estado = 'activo'");
        $stCount->execute([$idAf]);
        $actuales = (int) $stCount->fetchColumn();
        if ($actuales >= $maxFotos) {
            throw new Exception('Límite de galería alcanzado (' . $maxFotos . ' fotos máximo para este plan)');
        }
        if (empty($_FILES['galeria']['name'])) {
            throw new Exception('No se recibieron imágenes');
        }
        $nombres = $_FILES['galeria']['name'];
        if (!is_array($nombres)) {
            $nombres = [$nombres];
            $_FILES['galeria'] = [
                'name' => [$_FILES['galeria']['name']],
                'type' => [$_FILES['galeria']['type']],
                'tmp_name' => [$_FILES['galeria']['tmp_name']],
                'error' => [$_FILES['galeria']['error']],
                'size' => [$_FILES['galeria']['size']],
            ];
        }
        $stOrd = $pdo->prepare('SELECT COALESCE(MAX(orden), 0) FROM directorio_afiliado_galeria WHERE id_afiliado = ?');
        $stOrd->execute([$idAf]);
        $orden = (int) $stOrd->fetchColumn();
        $insertados = 0;
        $total = count($_FILES['galeria']['name']);
        for ($i = 0; $i < $total; $i++) {
            if ($actuales + $insertados >= $maxFotos) {
                break;
            }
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
            $url = afiliados_procesar_galeria_archivo($file, 'af_gal');
            $orden++;
            $pdo->prepare(
                'INSERT INTO directorio_afiliado_galeria (id_afiliado, url_imagen, orden, estado) VALUES (?,?,?,?)'
            )->execute([$idAf, $url, $orden, 'activo']);
            $insertados++;
        }
        if ($insertados === 0) {
            throw new Exception('No se pudo procesar ninguna imagen');
        }
        directorio_afiliado_touch_actualizacion($pdo, $idAf);
        afiliados_invalidar_cache_publico();
        echo json_encode(['ok' => true, 'msg' => 'Imágenes agregadas a la galería', 'insertados' => $insertados], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'galeria_eliminar') {
        $idGal = afiliados_post_int('id_galeria', 0);
        $idAf = afiliados_post_int('id_afiliado', 0);
        if ($idGal <= 0 || !afiliados_afiliado_existe($pdo, $idAf)) {
            throw new Exception('Datos de galería inválidos');
        }
        $st = $pdo->prepare('SELECT url_imagen FROM directorio_afiliado_galeria WHERE id_galeria = ? AND id_afiliado = ? LIMIT 1');
        $st->execute([$idGal, $idAf]);
        $url = $st->fetchColumn();
        if (!$url) {
            throw new Exception('Imagen no encontrada');
        }
        $pdo->prepare('DELETE FROM directorio_afiliado_galeria WHERE id_galeria = ? AND id_afiliado = ?')->execute([$idGal, $idAf]);
        afiliados_eliminar_archivo_galeria((string) $url);
        directorio_afiliado_touch_actualizacion($pdo, $idAf);
        afiliados_invalidar_cache_publico();
        echo json_encode(['ok' => true, 'msg' => 'Imagen eliminada de la galería'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'catalogo_toggle') {
        $idAf = afiliados_post_int('id_afiliado', 0);
        if ($idAf <= 0 || !afiliados_afiliado_existe($pdo, $idAf)) {
            throw new Exception('Afiliado inválido');
        }
        $stPlan = $pdo->prepare('SELECT id_plan FROM directorio_afiliados WHERE id_afiliado = ? LIMIT 1');
        $stPlan->execute([$idAf]);
        $idPlan = (int) ($stPlan->fetchColumn() ?: 0);
        $planFeatures = afiliados_plan_features($pdo, $idPlan);
        if (empty($planFeatures['catalogo'])) {
            throw new Exception('El plan no incluye catálogo');
        }
        directorio_catalogo_config_asegurar($pdo, $idAf);
        $activo = !empty($_POST['catalogo_activo']) ? 1 : 0;
        $pdo->prepare(
            'UPDATE directorio_afiliado_catalogo_config SET catalogo_activo = ?, fecha_actualizacion = NOW() WHERE id_afiliado = ?'
        )->execute([$activo, $idAf]);
        directorio_afiliado_touch_actualizacion($pdo, $idAf);
        afiliados_invalidar_cache_publico();
        echo json_encode(['ok' => true, 'msg' => 'Catálogo actualizado', 'catalogo_activo' => $activo], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'eliminar') {
        $id = (int) ($_POST['id_afiliado'] ?? 0);
        if ($id <= 0) {
            throw new Exception('ID de afiliado inválido');
        }
        $st = $pdo->prepare('SELECT nombre_comercial FROM directorio_afiliados WHERE id_afiliado = ? LIMIT 1');
        $st->execute([$id]);
        if (!$st->fetchColumn()) {
            throw new Exception('Afiliado no encontrado');
        }
        $stGal = $pdo->prepare('SELECT url_imagen FROM directorio_afiliado_galeria WHERE id_afiliado = ?');
        $stGal->execute([$id]);
        while ($row = $stGal->fetch(PDO::FETCH_ASSOC)) {
            afiliados_eliminar_archivo_galeria((string) ($row['url_imagen'] ?? ''));
        }
        $pdo->beginTransaction();
        try {
            directorio_afiliado_eliminar_dependencias($pdo, $id);
            $pdo->prepare('DELETE FROM directorio_afiliados WHERE id_afiliado = ?')->execute([$id]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        afiliados_invalidar_cache_publico();
        echo json_encode(['ok' => true, 'msg' => 'Afiliado eliminado correctamente'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'estado_cuenta_listar') {
        require_once __DIR__ . '/../../../../includes/directorio_cupon_helper.php';

        $busqueda = trim((string) ($_GET['busqueda'] ?? ''));
        $facturadoFiltro = trim((string) ($_GET['facturado'] ?? ''));
        $sortCol = trim((string) ($_GET['sort'] ?? 'fecha_fin'));
        $sortDir = strtoupper((string) ($_GET['dir'] ?? 'ASC'));
        $allowedSorts = [
            'id_afiliado' => 'a.id_afiliado',
            'nombre_comercial' => 'a.nombre_comercial',
            'plan_nombre' => 'p.nombre',
            'importe_cobrar' => 'importe_efectivo',
            'descuento' => 'descuento_efectivo',
            'fecha_fin' => 's.fecha_fin',
            'periodo_facturacion' => 's.periodo_facturacion',
        ];
        if (!array_key_exists($sortCol, $allowedSorts)) {
            $sortCol = 'fecha_fin';
        }
        if ($sortDir !== 'ASC' && $sortDir !== 'DESC') {
            $sortDir = 'ASC';
        }
        $per = admin_pagination_allowed_per_page(isset($_GET['per_page']) ? (int) $_GET['per_page'] : null);
        $page = max(1, (int) ($_GET['page'] ?? 1));

        $where = [
            "s.estado IN ('activo','pendiente','vencido')",
            directorio_afiliado_sql_solo_oficiales('a'),
        ];
        $params = [];
        if ($busqueda !== '') {
            $where[] = '(a.nombre_comercial LIKE :q OR a.slug LIKE :q OR a.correo LIKE :q OR CAST(a.id_afiliado AS CHAR) LIKE :q)';
            $params[':q'] = '%' . $busqueda . '%';
        }
        $whereSql = ' WHERE ' . implode(' AND ', $where);

        // Última suscripción por afiliado (mayor id_suscripcion)
        $baseFrom = '
            FROM directorio_suscripcion s
            INNER JOIN (
                SELECT id_afiliado, MAX(id_suscripcion) AS max_id
                FROM directorio_suscripcion
                WHERE estado IN (\'activo\',\'pendiente\',\'vencido\')
                GROUP BY id_afiliado
            ) latest ON latest.max_id = s.id_suscripcion
            INNER JOIN directorio_afiliados a ON a.id_afiliado = s.id_afiliado
            LEFT JOIN directorio_plan p ON p.id_plan = s.id_plan
            LEFT JOIN (
                SELECT v1.id_venta, v1.id_suscripcion, v1.serie, v1.numero, v1.tipo_documento,
                       v1.total, v1.saldo_pendiente, v1.estado
                FROM ventas v1
                INNER JOIN (
                    SELECT id_suscripcion, MAX(id_venta) AS max_id
                    FROM ventas
                    WHERE estado <> \'anulado\' AND id_suscripcion IS NOT NULL
                    GROUP BY id_suscripcion
                ) vx ON vx.max_id = v1.id_venta
            ) v ON v.id_suscripcion = s.id_suscripcion
        ';

        $selectCalc = "
            SELECT a.id_afiliado, a.nombre_comercial, a.razon_social, a.logotipo, a.slug,
                   s.id_suscripcion, s.id_plan, s.periodo_facturacion, s.fecha_inicio, s.fecha_fin, s.estado AS suscripcion_estado,
                   s.precio_lista, s.descuento, s.importe_cobrar, s.id_cupon,
                   p.nombre AS plan_nombre, p.precio_mensual, p.precio_trimestral, p.precio_anual,
                   v.id_venta, v.serie AS venta_serie, v.numero AS venta_numero, v.tipo_documento AS venta_tipo,
                   v.total AS venta_total, v.saldo_pendiente AS venta_saldo, v.estado AS venta_estado,
                   CASE
                     WHEN NULLIF(s.precio_lista, 0) IS NOT NULL THEN s.precio_lista
                     WHEN COALESCE(s.importe_cobrar, 0) > 0 OR COALESCE(s.descuento, 0) > 0
                       THEN ROUND(COALESCE(s.importe_cobrar, 0) + COALESCE(s.descuento, 0), 2)
                     WHEN s.periodo_facturacion = 'anual' THEN COALESCE(p.precio_anual, 0)
                     WHEN s.periodo_facturacion = 'trimestral' THEN COALESCE(p.precio_trimestral, 0)
                     ELSE COALESCE(p.precio_mensual, 0)
                   END AS importe_efectivo,
                   COALESCE(s.descuento, 0) AS descuento_efectivo
            " . $baseFrom . $whereSql;

        $countSql = 'SELECT COUNT(*) FROM (' . $selectCalc . ') t';
        if ($facturadoFiltro === '1') {
            $countSql = 'SELECT COUNT(*) FROM (' . $selectCalc . ') t WHERE t.id_venta IS NOT NULL';
        } elseif ($facturadoFiltro === '0') {
            $countSql = 'SELECT COUNT(*) FROM (' . $selectCalc . ') t WHERE t.id_venta IS NULL';
        }
        $countSt = $pdo->prepare($countSql);
        $countSt->execute($params);
        $total = (int) $countSt->fetchColumn();
        $meta = admin_pagination_meta($page, $per, $total);

        $orderSql = $allowedSorts[$sortCol] . ' ' . $sortDir;
        // Map aliases for outer sort when needed
        $outerSortMap = [
            'a.id_afiliado' => 'id_afiliado',
            'a.nombre_comercial' => 'nombre_comercial',
            'p.nombre' => 'plan_nombre',
            'importe_efectivo' => 'importe_efectivo',
            'descuento_efectivo' => 'descuento_efectivo',
            's.fecha_fin' => 'fecha_fin',
            's.periodo_facturacion' => 'periodo_facturacion',
        ];
        $outerCol = $outerSortMap[$allowedSorts[$sortCol]] ?? 'fecha_fin';

        $listSql = 'SELECT * FROM (' . $selectCalc . ') t';
        if ($facturadoFiltro === '1') {
            $listSql .= ' WHERE t.id_venta IS NOT NULL';
        } elseif ($facturadoFiltro === '0') {
            $listSql .= ' WHERE t.id_venta IS NULL';
        }
        $listSql .= ' ORDER BY t.' . $outerCol . ' ' . $sortDir . ', t.id_afiliado ASC
                      LIMIT ' . (int) $meta['per_page'] . ' OFFSET ' . (int) $meta['offset'];

        $st = $pdo->prepare($listSql);
        $st->execute($params);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];

        foreach ($rows as &$row) {
            $periodo = (string) ($row['periodo_facturacion'] ?? 'mensual');
            $precioLista = (float) ($row['precio_lista'] ?? 0);
            if ($precioLista <= 0) {
                if ($periodo === 'anual') {
                    $precioLista = (float) ($row['precio_anual'] ?? 0);
                } elseif ($periodo === 'trimestral') {
                    $precioLista = (float) ($row['precio_trimestral'] ?? 0);
                } else {
                    $precioLista = (float) ($row['precio_mensual'] ?? 0);
                }
            }
            $descuento = (float) ($row['descuento_efectivo'] ?? $row['descuento'] ?? 0);
            $importeStored = (float) ($row['importe_cobrar'] ?? 0);
            // Importe = monto bruto a cobrar; Saldo = Importe − Descuento.
            if ($precioLista > 0) {
                $importe = $precioLista;
            } elseif ($importeStored > 0 || $descuento > 0) {
                $importe = round($importeStored + $descuento, 2);
            } else {
                $importe = (float) ($row['importe_efectivo'] ?? 0);
            }
            $saldoPendiente = max(0.0, round($importe - $descuento, 2));
            $facturado = !empty($row['id_venta']);
            $saldo = $facturado
                ? (float) ($row['venta_saldo'] ?? 0)
                : $saldoPendiente;

            $fechaFin = trim((string) ($row['fecha_fin'] ?? ''));
            if ($fechaFin === '' || $fechaFin === '0000-00-00') {
                $fechaFin = directorio_suscripcion_fecha_fin(
                    $periodo,
                    trim((string) ($row['fecha_inicio'] ?? '')) ?: null
                );
            }

            $logo = trim((string) ($row['logotipo'] ?? ''));
            $row['logo_url'] = $logo !== '' ? $logo : '';
            $row['precio_lista'] = round($precioLista, 2);
            $row['descuento'] = round($descuento, 2);
            $row['importe_cobrar'] = round($importe, 2);
            $row['saldo'] = round($saldo, 2);
            $row['facturado'] = $facturado ? 1 : 0;
            $row['fecha_vencimiento'] = $fechaFin;
            $row['periodo_label'] = function_exists('directorio_periodo_etiqueta')
                ? directorio_periodo_etiqueta($periodo)
                : ($periodo === 'anual' ? 'Anual' : ($periodo === 'trimestral' ? 'Trimestral' : 'Mensual'));
            if ($facturado && !empty($row['venta_serie'])) {
                $row['venta_label'] = (string) $row['venta_serie'] . '-' . (string) $row['venta_numero'];
            } else {
                $row['venta_label'] = '';
            }
        }
        unset($row);

        echo json_encode(['ok' => true, 'data' => $rows, 'pagination' => $meta], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'facturar_suscripcion' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        require_once __DIR__ . '/../../../../includes/ventas_directorio_helper.php';
        require_once __DIR__ . '/../../../includes/panel_auth.php';

        $idSuscripcion = (int) ($_POST['id_suscripcion'] ?? 0);
        $tipoDoc = trim((string) ($_POST['tipo_documento'] ?? 'nota_venta'));
        if ($idSuscripcion <= 0) {
            throw new Exception('Suscripción inválida');
        }
        if (!in_array($tipoDoc, ['nota_venta', 'boleta', 'factura'], true)) {
            throw new Exception('Tipo de documento inválido');
        }
        $idUsuarioAdmin = function_exists('resolveSessionUserId')
            ? resolveSessionUserId($_SESSION['usuario'] ?? [])
            : (int) ($_SESSION['usuario']['id'] ?? 0);

        $result = ventas_dir_emitir_suscripcion($pdo, $idSuscripcion, $tipoDoc, $idUsuarioAdmin);
        echo json_encode($result, JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'listar_busqueda_internet') {
        $busqueda = trim((string) ($_GET['busqueda'] ?? ''));
        $sortCol = trim((string) ($_GET['sort'] ?? 'fecha_registro'));
        $sortDir = strtoupper((string) ($_GET['dir'] ?? 'DESC'));
        $allowedSorts = [
            'id_afiliado' => 'a.id_afiliado',
            'nombre_comercial' => 'a.nombre_comercial',
            'celular' => 'a.celular',
            'fecha_registro' => 'a.fecha_registro',
            'url_fuente' => 'a.url_fuente',
        ];
        if (!array_key_exists($sortCol, $allowedSorts)) {
            $sortCol = 'fecha_registro';
        }
        if ($sortDir !== 'ASC' && $sortDir !== 'DESC') {
            $sortDir = 'DESC';
        }
        $per = admin_pagination_allowed_per_page(isset($_GET['per_page']) ? (int) $_GET['per_page'] : null);
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $where = ["a.origen_listado = 'busqueda_internet'"];
        $params = [];
        if ($busqueda !== '') {
            $where[] = '(a.nombre_comercial LIKE :q OR a.celular LIKE :q OR a.url_fuente LIKE :q OR r.nombre LIKE :q)';
            $params[':q'] = '%' . $busqueda . '%';
        }
        $whereSql = ' WHERE ' . implode(' AND ', $where);
        $countSt = $pdo->prepare(
            'SELECT COUNT(*) FROM directorio_afiliados a
             LEFT JOIN directorio_rubro r ON r.id_rubro = a.id_rubro' . $whereSql
        );
        $countSt->execute($params);
        $meta = admin_pagination_meta($page, $per, (int) $countSt->fetchColumn());
        $sql = 'SELECT a.id_afiliado, a.nombre_comercial, a.celular, a.whatsapp, a.url_fuente,
                       a.fecha_registro, a.estado, r.nombre AS rubro_nombre
                FROM directorio_afiliados a
                LEFT JOIN directorio_rubro r ON r.id_rubro = a.id_rubro'
            . $whereSql
            . ' ORDER BY ' . $allowedSorts[$sortCol] . ' ' . $sortDir
            . ' LIMIT :lim OFFSET :off';
        $st = $pdo->prepare($sql);
        foreach ($params as $k => $v) {
            $st->bindValue($k, $v);
        }
        $st->bindValue(':lim', $meta['per_page'], PDO::PARAM_INT);
        $st->bindValue(':off', $meta['offset'], PDO::PARAM_INT);
        $st->execute();
        $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
        foreach ($rows as &$row) {
            $row['fecha_registro_fmt'] = portal_format_fecha_actualizacion($row['fecha_registro'] ?? null, true);
        }
        unset($row);
        echo json_encode(['ok' => true, 'data' => $rows, 'pagination' => $meta], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'plantilla_busqueda_internet') {
        $formato = strtolower(trim((string) ($_GET['formato'] ?? 'xlsx')));
        directorio_bi_enviar_plantilla($formato);
        exit;
    }

    if ($action === 'importar_busqueda_internet' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        if (empty($_FILES['archivo']) || !is_array($_FILES['archivo'])) {
            throw new Exception('Seleccione un archivo Excel o CSV');
        }
        $filas = directorio_bi_parse_upload($_FILES['archivo']);
        if ($filas === []) {
            throw new Exception('El archivo no tiene filas de datos');
        }
        $res = directorio_bi_importar_filas($pdo, $filas);
        $msgOk = $res['importados'] === 1
            ? 'Se importó 1 negocio'
            : 'Se importaron ' . $res['importados'] . ' negocios';
        if ($res['omitidos'] !== []) {
            $msgOk .= '. Se omitieron ' . count($res['omitidos']) . '.';
        }
        echo json_encode([
            'ok' => true,
            'msg' => $msgOk,
            'importados' => $res['importados'],
            'omitidos' => $res['omitidos'],
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'eliminar_busqueda_internet' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $id = (int) ($_POST['id_afiliado'] ?? 0);
        if ($id <= 0) {
            throw new Exception('ID inválido');
        }
        $st = $pdo->prepare(
            "SELECT id_afiliado, nombre_comercial FROM directorio_afiliados
             WHERE id_afiliado = ? AND origen_listado = 'busqueda_internet' LIMIT 1"
        );
        $st->execute([$id]);
        if (!$st->fetch(PDO::FETCH_ASSOC)) {
            throw new Exception('Registro de búsqueda internet no encontrado');
        }
        $pdo->beginTransaction();
        try {
            directorio_afiliado_eliminar_dependencias($pdo, $id);
            $pdo->prepare('DELETE FROM directorio_afiliados WHERE id_afiliado = ?')->execute([$id]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        afiliados_invalidar_cache_publico();
        echo json_encode(['ok' => true, 'msg' => 'Registro eliminado'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    admin_api_deny(400, 'Acción no válida');
} catch (Throwable $e) {
    admin_api_deny(400, $e->getMessage());
}
