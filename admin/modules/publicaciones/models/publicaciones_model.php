<?php
declare(strict_types=1);
require_once __DIR__ . '/../../../includes/api_bootstrap.php';
admin_api_bootstrap(['auth' => 'roles', 'roles' => ['admin', 'reportero']]);
require_once __DIR__ . '/../../../includes/pagination_helper.php';
require_once __DIR__ . '/../../../../includes/directorio_publicacion_helper.php';
require_once __DIR__ . '/../../../../includes/directorio_publicacion_moderacion_helper.php';
require_once __DIR__ . '/../../../../includes/cache_helper.php';

$pdo = $GLOBALS['pdo'];
$action = $_GET['action'] ?? $_POST['action'] ?? 'listar';
$rolSesion = (string) ($_SESSION['usuario']['rol'] ?? '');
$esReportero = $rolSesion === 'reportero';
$esAdmin = $rolSesion === 'admin';

function pub_post_str(string $key, ?string $default = null): ?string
{
    if (!array_key_exists($key, $_POST)) {
        return $default;
    }
    $v = trim((string) $_POST[$key]);
    return $v === '' ? $default : $v;
}

function pub_post_int(string $key, int $default = 0): int
{
    if (!array_key_exists($key, $_POST)) {
        return $default;
    }
    $v = trim((string) $_POST[$key]);
    return $v === '' ? $default : (int) $v;
}

function pub_require_admin(bool $esAdmin): void
{
    if (!$esAdmin) {
        admin_api_deny(403, 'Solo administradores');
    }
}

function pub_assert_noticia_acceso(PDO $pdo, int $id, bool $esReportero): void
{
    if (!$esReportero || $id <= 0) {
        return;
    }
    $st = $pdo->prepare(
        "SELECT tipo_contenido FROM directorio_publicacion WHERE id_publicacion = ? LIMIT 1"
    );
    $st->execute([$id]);
    $tipo = (string) ($st->fetchColumn() ?: '');
    if ($tipo !== 'noticia') {
        admin_api_deny(403, 'Solo puede gestionar noticias');
    }
}

function admin_api_json_response(array $data): void
{
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    switch ($action) {
        case 'listar':
            $page = max(1, pub_post_int('page', (int) ($_GET['page'] ?? 1)));
            $perPage = admin_pagination_allowed_per_page((int) ($_GET['per_page'] ?? $_POST['per_page'] ?? 15));
            $q = trim((string) ($_GET['q'] ?? $_POST['q'] ?? ''));
            $estado = trim((string) ($_GET['estado'] ?? $_POST['estado'] ?? ''));
            $filtroCola = trim((string) ($_GET['filtro_cola'] ?? $_POST['filtro_cola'] ?? ''));
            $idAfiliado = (int) ($_GET['id_afiliado'] ?? $_POST['id_afiliado'] ?? 0);
            $tipoAutor = trim((string) ($_GET['tipo_autor'] ?? $_POST['tipo_autor'] ?? ''));
            $tipoContenido = trim((string) ($_GET['tipo_contenido'] ?? $_POST['tipo_contenido'] ?? ''));
            $idCategoria = (int) ($_GET['id_categoria'] ?? $_POST['id_categoria'] ?? 0);

            $where = ['1=1'];
            $params = [];
            if ($esReportero) {
                $where[] = "p.tipo_contenido = 'noticia'";
            }
            if ($q !== '') {
                $where[] = '(p.contenido LIKE :q OR p.titulo LIKE :q OR a.nombre_comercial LIKE :q OR g.nombre LIKE :q OR u.nombres LIKE :q)';
                $params[':q'] = '%' . $q . '%';
            }
            if ($estado !== '' && in_array($estado, ['activo', 'oculto', 'pendiente'], true)) {
                $where[] = 'p.estado = :estado';
                $params[':estado'] = $estado;
            }
            if ($filtroCola === 'reportadas' && !$esReportero) {
                $where[] = 'p.reportes_count > 0';
            }
            if ($idAfiliado > 0 && !$esReportero) {
                $where[] = 'p.id_afiliado = :id_af';
                $params[':id_af'] = $idAfiliado;
            }
            if ($tipoAutor !== '' && in_array($tipoAutor, ['usuario', 'afiliado', 'guia'], true) && !$esReportero) {
                $where[] = 'p.tipo_autor = :tipo_autor';
                $params[':tipo_autor'] = $tipoAutor;
            }
            if ($tipoContenido !== '' && in_array($tipoContenido, ['social', 'noticia'], true) && !$esReportero) {
                $where[] = 'p.tipo_contenido = :tipo_contenido';
                $params[':tipo_contenido'] = $tipoContenido;
            }
            if ($idCategoria > 0) {
                $where[] = 'p.id_categoria = :id_cat';
                $params[':id_cat'] = $idCategoria;
            }
            $whereSql = ' WHERE ' . implode(' AND ', $where);

            $stCount = $pdo->prepare(
                'SELECT COUNT(*) FROM directorio_publicacion p
                 INNER JOIN usuario u ON u.id_usuario = p.id_usuario
                 LEFT JOIN directorio_afiliados a ON a.id_afiliado = p.id_afiliado
                 LEFT JOIN guia_punto g ON g.id_punto = p.id_punto' . $whereSql
            );
            foreach ($params as $k => $v) {
                $stCount->bindValue($k, $v);
            }
            $stCount->execute();
            $total = (int) $stCount->fetchColumn();
            $meta = admin_pagination_meta($page, $perPage, $total);

            $sortCol = (string) ($_GET['sort'] ?? $_POST['sort'] ?? 'fecha_publicacion');
            $sortDir = strtoupper((string) ($_GET['dir'] ?? $_POST['dir'] ?? 'DESC'));
            $allowedSorts = [
                'id_publicacion' => 'p.id_publicacion',
                'autor' => 'u.nombres',
                'tipo_autor' => 'p.tipo_autor',
                'likes' => 'p.likes',
                'estado' => 'p.estado',
                'reportes' => 'p.reportes_count',
                'fecha_publicacion' => 'p.fecha_publicacion',
            ];
            if (!array_key_exists($sortCol, $allowedSorts)) {
                $sortCol = 'fecha_publicacion';
            }
            $orderColSql = $allowedSorts[$sortCol];
            $sortDir = ($sortDir === 'ASC') ? 'ASC' : 'DESC';

            $sql = directorio_publicacion_select_base() . $whereSql
                . ' ORDER BY ' . $orderColSql . ' ' . $sortDir . ' LIMIT ' . (int) $meta['per_page']
                . ' OFFSET ' . (int) $meta['offset'];
            $st = $pdo->prepare($sql);
            foreach ($params as $k => $v) {
                $st->bindValue($k, $v);
            }
            $st->execute();
            $rows = [];
            while ($row = $st->fetch(PDO::FETCH_ASSOC)) {
                $rows[] = directorio_publicacion_formatear_feed($row);
            }
            admin_api_json_response(['ok' => true, 'data' => $rows, 'pagination' => $meta]);
            break;

        case 'obtener':
            $id = pub_post_int('id_publicacion', (int) ($_GET['id_publicacion'] ?? 0));
            if ($id <= 0) {
                echo json_encode(['ok' => false, 'msg' => 'ID inválido'], JSON_UNESCAPED_UNICODE);
                break;
            }
            pub_assert_noticia_acceso($pdo, $id, $esReportero);
            $st = $pdo->prepare(directorio_publicacion_select_base() . ' WHERE p.id_publicacion = ? LIMIT 1');
            $st->execute([$id]);
            $row = $st->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                admin_api_deny(404, 'No encontrado');
            }
            echo json_encode(['ok' => true, 'data' => directorio_publicacion_formatear_feed($row)], JSON_UNESCAPED_UNICODE);
            break;

        case 'categorias_opciones':
            echo json_encode(['ok' => true, 'data' => noticia_categorias_activas($pdo)], JSON_UNESCAPED_UNICODE);
            break;

        case 'afiliados_opciones':
            pub_require_admin($esAdmin);
            require_once __DIR__ . '/../../../../includes/directorio_horario_helper.php';
            $st = $pdo->query(
                "SELECT id_afiliado, nombre_comercial, logotipo FROM directorio_afiliados
                 WHERE estado = 'activo' ORDER BY nombre_comercial ASC"
            );
            $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
            foreach ($rows as &$row) {
                $row['logotipo_url'] = directorio_imagen_url($row['logotipo'] ?? null);
            }
            unset($row);
            echo json_encode(['ok' => true, 'data' => $rows], JSON_UNESCAPED_UNICODE);
            break;

        case 'guardar':
            $id = pub_post_int('id_publicacion');
            $tipoContenido = pub_post_str('tipo_contenido', 'social') ?? 'social';
            if ($esReportero) {
                $tipoContenido = 'noticia';
            }
            if (!in_array($tipoContenido, ['social', 'noticia'], true)) {
                $tipoContenido = 'social';
            }

            $contenido = directorio_publicacion_sanitizar_contenido((string) ($_POST['contenido'] ?? ''));
            $estadoManual = pub_post_str('estado', 'activo') ?? 'activo';
            $sinRevision = !empty($_POST['pub_sin_revision']);
            $imagenActual = pub_post_str('imagen_actual');
            $idUsuario = (int) ($_SESSION['usuario']['id'] ?? $_SESSION['usuario']['id_usuario'] ?? 0);

            if ($id > 0) {
                pub_assert_noticia_acceso($pdo, $id, $esReportero);
            }

            if ($contenido === '') {
                echo json_encode(['ok' => false, 'msg' => 'Escriba el contenido'], JSON_UNESCAPED_UNICODE);
                break;
            }
            if (!in_array($estadoManual, ['activo', 'oculto', 'pendiente'], true)) {
                $estadoManual = 'activo';
            }

            $fechaCreacion = null;
            $oldImg = null;
            $oldSlug = null;
            $esNueva = $id <= 0;
            if ($id > 0) {
                $stOld = $pdo->prepare(
                    'SELECT imagen, fecha_publicacion, slug, tipo_contenido FROM directorio_publicacion WHERE id_publicacion = ? LIMIT 1'
                );
                $stOld->execute([$id]);
                $oldRow = $stOld->fetch(PDO::FETCH_ASSOC) ?: null;
                $oldImg = $oldRow['imagen'] ?? null;
                $fechaCreacion = (string) ($oldRow['fecha_publicacion'] ?? '');
                $oldSlug = (string) ($oldRow['slug'] ?? '');
                if ($esReportero || (string) ($oldRow['tipo_contenido'] ?? '') === 'noticia') {
                    $tipoContenido = 'noticia';
                }
            }

            $imagen = directorio_publicacion_procesar_imagen('imagen', $imagenActual, $fechaCreacion);

            if ($tipoContenido === 'noticia') {
                $titulo = trim((string) ($_POST['titulo'] ?? ''));
                $idCategoria = pub_post_int('id_categoria');
                if ($titulo === '' || mb_strlen($titulo, 'UTF-8') > 200) {
                    echo json_encode(['ok' => false, 'msg' => 'Ingrese un título válido'], JSON_UNESCAPED_UNICODE);
                    break;
                }
                if (!noticia_categoria_activa($pdo, $idCategoria)) {
                    echo json_encode(['ok' => false, 'msg' => 'Seleccione una categoría'], JSON_UNESCAPED_UNICODE);
                    break;
                }
                $slug = noticia_slug_unico($pdo, $titulo, $id > 0 ? $id : null);
                $idAfiliado = null;
                $tipoAutor = 'usuario';

                if ($esNueva) {
                    $estadoFinal = ($esAdmin && $sinRevision) ? 'activo' : 'activo';
                    $motivoMod = null;
                    $detalleMod = null;
                } else {
                    $estadoFinal = $estadoManual;
                    $motivoMod = $estadoFinal === 'activo' ? null : pub_post_str('motivo_moderacion');
                    $detalleMod = pub_post_str('moderacion_detalle');
                }

                if ($id > 0) {
                    if ($imagen !== $oldImg && $oldImg) {
                        directorio_publicacion_eliminar_imagen((string) $oldImg);
                    }
                    $pdo->prepare(
                        'UPDATE directorio_publicacion
                         SET id_afiliado = NULL, id_punto = NULL, tipo_autor = \'usuario\', tipo_contenido = \'noticia\',
                             titulo = ?, slug = ?, id_categoria = ?, contenido = ?, imagen = ?, estado = ?,
                             motivo_moderacion = ?, moderacion_detalle = ?, fecha_actualizado = NOW()
                         WHERE id_publicacion = ?'
                    )->execute([
                        $titulo, $slug, $idCategoria, $contenido, $imagen, $estadoFinal,
                        $motivoMod, $detalleMod, $id,
                    ]);
                } else {
                    $pdo->prepare(
                        'INSERT INTO directorio_publicacion
                         (id_afiliado, id_usuario, tipo_autor, tipo_contenido, titulo, slug, id_categoria,
                          contenido, imagen, estado, motivo_moderacion, moderacion_detalle)
                         VALUES (NULL, ?, \'usuario\', \'noticia\', ?, ?, ?, ?, ?, ?, ?, ?)'
                    )->execute([
                        $idUsuario, $titulo, $slug, $idCategoria, $contenido, $imagen,
                        $estadoFinal, $motivoMod, $detalleMod,
                    ]);
                    $id = (int) $pdo->lastInsertId();
                }
            } else {
                pub_require_admin($esAdmin);
                $idAfiliado = pub_post_int('id_afiliado');
                if ($idAfiliado <= 0) {
                    echo json_encode(['ok' => false, 'msg' => 'Seleccione un afiliado'], JSON_UNESCAPED_UNICODE);
                    break;
                }
                if (!directorio_publicacion_afiliado_activo($pdo, $idAfiliado)) {
                    echo json_encode(['ok' => false, 'msg' => 'Afiliado no activo'], JSON_UNESCAPED_UNICODE);
                    break;
                }

                if ($esNueva) {
                    if ($sinRevision) {
                        $estadoFinal = 'activo';
                        $motivoMod = null;
                        $detalleMod = null;
                    } else {
                        $mod = pub_moderacion_resolver_estado($pdo, $contenido, $imagen, true);
                        $estadoFinal = $mod['estado'];
                        $motivoMod = $mod['motivo'];
                        $detalleMod = $mod['detalle'];
                    }
                } else {
                    $estadoFinal = $estadoManual;
                    $motivoMod = $estadoFinal === 'activo' ? null : pub_post_str('motivo_moderacion');
                    $detalleMod = pub_post_str('moderacion_detalle');
                }

                if ($id > 0) {
                    if ($imagen !== $oldImg && $oldImg) {
                        directorio_publicacion_eliminar_imagen((string) $oldImg);
                    }
                    $pdo->prepare(
                        'UPDATE directorio_publicacion
                         SET id_afiliado = ?, tipo_autor = \'afiliado\', tipo_contenido = \'social\',
                             titulo = NULL, slug = NULL, id_categoria = NULL,
                             contenido = ?, imagen = ?, estado = ?,
                             motivo_moderacion = ?, moderacion_detalle = ?, fecha_actualizado = NOW()
                         WHERE id_publicacion = ?'
                    )->execute([$idAfiliado, $contenido, $imagen, $estadoFinal, $motivoMod, $detalleMod, $id]);
                } else {
                    $pdo->prepare(
                        'INSERT INTO directorio_publicacion
                         (id_afiliado, id_usuario, tipo_autor, tipo_contenido, contenido, imagen, estado, motivo_moderacion, moderacion_detalle)
                         VALUES (?, ?, \'afiliado\', \'social\', ?, ?, ?, ?, ?)'
                    )->execute([$idAfiliado, $idUsuario, $contenido, $imagen, $estadoFinal, $motivoMod, $detalleMod]);
                    $id = (int) $pdo->lastInsertId();
                }
            }

            if ($estadoFinal === 'activo') {
                cache_invalidate_publicaciones_feed();
            }
            $msg = $esNueva && $estadoFinal === 'pendiente'
                ? pub_moderacion_mensaje_guardado($estadoFinal)
                : ($tipoContenido === 'noticia' ? 'Noticia guardada' : 'Publicación guardada');
            echo json_encode(['ok' => true, 'msg' => $msg, 'id_publicacion' => $id, 'estado' => $estadoFinal], JSON_UNESCAPED_UNICODE);
            break;

        case 'eliminar':
            $id = pub_post_int('id_publicacion');
            if ($id <= 0) {
                echo json_encode(['ok' => false, 'msg' => 'ID inválido'], JSON_UNESCAPED_UNICODE);
                break;
            }
            pub_assert_noticia_acceso($pdo, $id, $esReportero);
            $st = $pdo->prepare('SELECT imagen FROM directorio_publicacion WHERE id_publicacion = ? LIMIT 1');
            $st->execute([$id]);
            $img = $st->fetchColumn();
            $pdo->prepare('DELETE FROM directorio_publicacion WHERE id_publicacion = ?')->execute([$id]);
            if ($img) {
                directorio_publicacion_eliminar_imagen((string) $img);
            }
            cache_invalidate_publicaciones_feed();
            echo json_encode(['ok' => true, 'msg' => 'Publicación eliminada'], JSON_UNESCAPED_UNICODE);
            break;

        case 'comentarios_listar':
            pub_require_admin($esAdmin);
            $id = pub_post_int('id_publicacion', (int) ($_GET['id_publicacion'] ?? 0));
            if ($id <= 0) {
                echo json_encode(['ok' => false, 'msg' => 'ID inválido'], JSON_UNESCAPED_UNICODE);
                break;
            }
            $st = $pdo->prepare(
                "SELECT c.*, u.nombres, u.apellidos FROM directorio_publicacion_comentario c
                 INNER JOIN usuario u ON u.id_usuario = c.id_usuario
                 WHERE c.id_publicacion = ? ORDER BY c.fecha_comentario DESC"
            );
            $st->execute([$id]);
            echo json_encode(['ok' => true, 'data' => $st->fetchAll(PDO::FETCH_ASSOC)], JSON_UNESCAPED_UNICODE);
            break;

        case 'comentario_ocultar':
            pub_require_admin($esAdmin);
            $idCom = pub_post_int('id_comentario');
            if ($idCom <= 0) {
                echo json_encode(['ok' => false, 'msg' => 'ID inválido'], JSON_UNESCAPED_UNICODE);
                break;
            }
            $st = $pdo->prepare('SELECT id_publicacion FROM directorio_publicacion_comentario WHERE id_comentario = ? LIMIT 1');
            $st->execute([$idCom]);
            $idPub = (int) $st->fetchColumn();
            $pdo->prepare("UPDATE directorio_publicacion_comentario SET estado = 'oculto' WHERE id_comentario = ?")
                ->execute([$idCom]);
            if ($idPub > 0) {
                directorio_publicacion_sync_contadores($pdo, $idPub);
            }
            cache_invalidate_publicaciones_feed();
            echo json_encode(['ok' => true, 'msg' => 'Comentario oculto'], JSON_UNESCAPED_UNICODE);
            break;

        case 'aprobar':
            pub_require_admin($esAdmin);
            $id = pub_post_int('id_publicacion');
            if ($id <= 0) {
                admin_api_deny(400, 'ID inválido');
            }
            $pdo->prepare(
                "UPDATE directorio_publicacion
                 SET estado = 'activo', motivo_moderacion = NULL, moderacion_detalle = NULL, fecha_actualizado = NOW()
                 WHERE id_publicacion = ?"
            )->execute([$id]);
            cache_invalidate_publicaciones_feed();
            echo json_encode(['ok' => true, 'msg' => 'Publicación aprobada'], JSON_UNESCAPED_UNICODE);
            break;

        case 'ocultar':
            $id = pub_post_int('id_publicacion');
            if ($id <= 0) {
                admin_api_deny(400, 'ID inválido');
            }
            pub_assert_noticia_acceso($pdo, $id, $esReportero);
            $motivo = pub_post_str('motivo_moderacion', 'admin') ?? 'admin';
            $pdo->prepare(
                "UPDATE directorio_publicacion
                 SET estado = 'oculto', motivo_moderacion = ?, fecha_actualizado = NOW()
                 WHERE id_publicacion = ?"
            )->execute([$motivo, $id]);
            cache_invalidate_publicaciones_feed();
            echo json_encode(['ok' => true, 'msg' => 'Publicación oculta'], JSON_UNESCAPED_UNICODE);
            break;

        case 'marcar_reportes_revisados':
            pub_require_admin($esAdmin);
            $id = pub_post_int('id_publicacion');
            if ($id <= 0) {
                admin_api_deny(400, 'ID inválido');
            }
            $pdo->prepare(
                "UPDATE directorio_publicacion_reporte SET estado = 'revisado' WHERE id_publicacion = ? AND estado = 'pendiente'"
            )->execute([$id]);
            echo json_encode(['ok' => true, 'msg' => 'Reportes marcados como revisados'], JSON_UNESCAPED_UNICODE);
            break;

        case 'obtener_config':
            pub_require_admin($esAdmin);
            echo json_encode(['ok' => true, 'data' => pub_moderacion_config_para_admin($pdo)], JSON_UNESCAPED_UNICODE);
            break;

        case 'guardar_config':
            pub_require_admin($esAdmin);
            pub_moderacion_guardar_config($pdo, $_POST);
            echo json_encode(['ok' => true, 'msg' => 'Configuración guardada', 'data' => pub_moderacion_config_para_admin($pdo)], JSON_UNESCAPED_UNICODE);
            break;

        case 'palabras_listar':
            pub_require_admin($esAdmin);
            $st = $pdo->query(
                "SELECT id_palabra, termino, estado FROM directorio_publicacion_palabra ORDER BY termino ASC"
            );
            echo json_encode(['ok' => true, 'data' => $st->fetchAll(PDO::FETCH_ASSOC) ?: []], JSON_UNESCAPED_UNICODE);
            break;

        case 'palabra_guardar':
            pub_require_admin($esAdmin);
            $idPal = pub_post_int('id_palabra');
            $termino = mb_strtolower(trim((string) ($_POST['termino'] ?? '')), 'UTF-8');
            $estadoPal = pub_post_str('estado', 'activo') ?? 'activo';
            if ($termino === '' || mb_strlen($termino, 'UTF-8') > 100) {
                admin_api_deny(400, 'Término inválido');
            }
            if (!in_array($estadoPal, ['activo', 'inactivo'], true)) {
                $estadoPal = 'activo';
            }
            if ($idPal > 0) {
                $pdo->prepare(
                    'UPDATE directorio_publicacion_palabra SET termino = ?, estado = ? WHERE id_palabra = ?'
                )->execute([$termino, $estadoPal, $idPal]);
            } else {
                $pdo->prepare(
                    'INSERT INTO directorio_publicacion_palabra (termino, estado) VALUES (?, ?)'
                )->execute([$termino, $estadoPal]);
                $idPal = (int) $pdo->lastInsertId();
            }
            echo json_encode(['ok' => true, 'msg' => 'Palabra guardada', 'id_palabra' => $idPal], JSON_UNESCAPED_UNICODE);
            break;

        case 'palabra_eliminar':
            pub_require_admin($esAdmin);
            $idPal = pub_post_int('id_palabra');
            if ($idPal <= 0) {
                admin_api_deny(400, 'ID inválido');
            }
            $pdo->prepare('DELETE FROM directorio_publicacion_palabra WHERE id_palabra = ?')->execute([$idPal]);
            echo json_encode(['ok' => true, 'msg' => 'Palabra eliminada'], JSON_UNESCAPED_UNICODE);
            break;

        default:
            admin_api_deny(400, 'Acción no válida');
    }
} catch (Throwable $e) {
    admin_api_deny(400, $e->getMessage());
}
