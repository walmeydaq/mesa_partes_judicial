<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../includes/evento_local_helper.php';
require_once __DIR__ . '/../../../includes/image_upload_helper.php';

function eventos_locales_normalizar_fecha(?string $value): ?string
{
    return evento_local_normalizar_datetime($value);
}

function eventos_locales_categorias_listar(PDO $pdo): array
{
    $st = $pdo->query(
        'SELECT id_categoria, nombre, slug
         FROM evento_local_categoria
         WHERE estado = \'activo\'
         ORDER BY nombre ASC'
    );
    return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
}

function eventos_locales_categoria_slugify(string $text): string
{
    $slug = preg_replace('/[^a-z0-9-]+/', '-', strtolower(trim($text)));
    $slug = trim((string) $slug, '-');
    return $slug !== '' ? $slug : 'tipo';
}

function eventos_locales_categorias_admin_listar(PDO $pdo): array
{
    $st = $pdo->query(
        'SELECT c.id_categoria, c.nombre, c.slug, c.estado,
                (SELECT COUNT(*) FROM evento_local e WHERE e.id_categoria = c.id_categoria) AS total_eventos
         FROM evento_local_categoria c
         ORDER BY c.nombre ASC'
    );
    return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
}

function eventos_locales_categoria_guardar(PDO $pdo, array $data): array
{
    $id = (int) ($data['id_categoria'] ?? 0);
    $nombre = trim((string) ($data['nombre'] ?? ''));
    $slug = trim((string) ($data['slug'] ?? ''));
    $estado = trim((string) ($data['estado'] ?? 'activo'));

    if ($nombre === '') {
        return ['ok' => false, 'msg' => 'El nombre del tipo es obligatorio.'];
    }
    if (mb_strlen($nombre) > 100) {
        return ['ok' => false, 'msg' => 'El nombre no puede superar 100 caracteres.'];
    }
    if (!in_array($estado, ['activo', 'inactivo'], true)) {
        $estado = 'activo';
    }

    if ($id > 0) {
        $chk = $pdo->prepare('SELECT id_categoria FROM evento_local_categoria WHERE id_categoria = ? LIMIT 1');
        $chk->execute([$id]);
        if (!$chk->fetchColumn()) {
            return ['ok' => false, 'msg' => 'Tipo no encontrado.'];
        }
        $st = $pdo->prepare(
            'UPDATE evento_local_categoria SET nombre = :nombre, estado = :estado WHERE id_categoria = :id'
        );
        $st->execute([':nombre' => $nombre, ':estado' => $estado, ':id' => $id]);
        return ['ok' => true, 'msg' => 'Tipo actualizado.'];
    }

    if ($slug === '') {
        $slug = eventos_locales_categoria_slugify($nombre);
    } else {
        $slug = eventos_locales_categoria_slugify($slug);
    }
    if ($slug === 'tipo' && $nombre !== '') {
        $slug = eventos_locales_categoria_slugify($nombre);
    }

    $dup = $pdo->prepare('SELECT id_categoria FROM evento_local_categoria WHERE slug = ? LIMIT 1');
    $dup->execute([$slug]);
    if ($dup->fetchColumn()) {
        return ['ok' => false, 'msg' => 'Ya existe un tipo con ese slug.'];
    }

    $st = $pdo->prepare(
        'INSERT INTO evento_local_categoria (nombre, slug, estado) VALUES (:nombre, :slug, :estado)'
    );
    $st->execute([':nombre' => $nombre, ':slug' => $slug, ':estado' => $estado]);
    return ['ok' => true, 'msg' => 'Tipo creado.', 'id_categoria' => (int) $pdo->lastInsertId()];
}

function eventos_locales_categoria_eliminar(PDO $pdo, int $id): array
{
    if ($id <= 0) {
        return ['ok' => false, 'msg' => 'ID inválido.'];
    }
    $st = $pdo->prepare('SELECT id_categoria FROM evento_local_categoria WHERE id_categoria = ? LIMIT 1');
    $st->execute([$id]);
    if (!$st->fetchColumn()) {
        return ['ok' => false, 'msg' => 'Tipo no encontrado.'];
    }

    $stUse = $pdo->prepare('SELECT COUNT(*) FROM evento_local WHERE id_categoria = ?');
    $stUse->execute([$id]);
    $total = (int) $stUse->fetchColumn();

    if ($total > 0) {
        $pdo->prepare("UPDATE evento_local_categoria SET estado = 'inactivo' WHERE id_categoria = ?")
            ->execute([$id]);
        return ['ok' => true, 'msg' => 'El tipo tiene eventos asociados; se desactivó en lugar de eliminar.'];
    }

    $pdo->prepare('DELETE FROM evento_local_categoria WHERE id_categoria = ?')->execute([$id]);
    return ['ok' => true, 'msg' => 'Tipo eliminado.'];
}

function eventos_locales_listar_where(array $filtros): array
{
    $where = ['1=1'];
    $params = [];

    $q = trim((string) ($filtros['q'] ?? ''));
    if ($q !== '') {
        $where[] = '(e.titulo LIKE :q OR e.lugar LIKE :q OR e.organizador LIKE :q)';
        $params[':q'] = '%' . $q . '%';
    }

    $idCat = (int) ($filtros['categoria'] ?? 0);
    if ($idCat > 0) {
        $where[] = 'e.id_categoria = :cat';
        $params[':cat'] = $idCat;
    }

    $tipo = trim((string) ($filtros['tipo'] ?? ''));
    if ($tipo === 'festividades') {
        $where[] = 'e.es_festividad = 1';
    } elseif ($tipo === 'eventos') {
        $where[] = 'IFNULL(e.es_festividad, 0) = 0';
    }

    $estado = trim((string) ($filtros['estado'] ?? ''));
    if ($estado !== '' && in_array($estado, ['publicado', 'borrador', 'cancelado'], true)) {
        $where[] = 'e.estado = :estado';
        $params[':estado'] = $estado;
    }

    return ['where' => $where, 'params' => $params];
}

function eventos_locales_listar_count(PDO $pdo, array $filtros = []): int
{
    $parts = eventos_locales_listar_where($filtros);
    $sql = 'SELECT COUNT(*) FROM evento_local e WHERE ' . implode(' AND ', $parts['where']);
    $st = $pdo->prepare($sql);
    $st->execute($parts['params']);
    return (int) $st->fetchColumn();
}

function eventos_locales_listar(PDO $pdo, array $filtros = [], ?int $limit = null, ?int $offset = null): array
{
    $parts = eventos_locales_listar_where($filtros);
    $where = $parts['where'];
    $params = $parts['params'];

    $sortCol = (string) ($filtros['sort'] ?? 'fecha_evento');
    $sortDir = strtoupper((string) ($filtros['dir'] ?? 'ASC'));
    $allowedSorts = [
        'titulo' => 'e.titulo',
        'categoria' => 'c.nombre',
        'fecha_inicio' => 'e.fecha_inicio',
        'fecha_evento' => 'COALESCE(e.fecha_evento, e.fecha_inicio)',
        'visitas' => 'e.visitas',
        'estado' => 'e.estado',
    ];
    if (!array_key_exists($sortCol, $allowedSorts)) {
        $sortCol = 'fecha_evento';
    }
    $orderColSql = $allowedSorts[$sortCol];
    if ($sortDir !== 'ASC' && $sortDir !== 'DESC') {
        $sortDir = 'ASC';
    }

    $sql = 'SELECT e.id_evento, e.titulo, e.descripcion, e.fecha_inicio, e.fecha_fin, e.fecha_evento, e.lugar,
                   e.organizador, e.url_imagen, e.url_banner_publicidad, e.estado, e.visitas, e.id_categoria,
                   e.es_festividad, e.mes, e.dia, e.mostrar_publicador,
                   c.nombre AS categoria_nombre, c.slug AS categoria_slug
            FROM evento_local e
            LEFT JOIN evento_local_categoria c ON c.id_categoria = e.id_categoria
            WHERE ' . implode(' AND ', $where) . '
            ORDER BY ' . $orderColSql . ' ' . $sortDir . ', e.id_evento DESC';

    if ($limit !== null) {
        $sql .= ' LIMIT ' . max(1, $limit) . ' OFFSET ' . max(0, (int) ($offset ?? 0));
    }

    $st = $pdo->prepare($sql);
    $st->execute($params);
    return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
}

function eventos_locales_obtener(PDO $pdo, int $id): ?array
{
    if ($id <= 0) {
        return null;
    }
    $st = $pdo->prepare(
        'SELECT e.*, c.nombre AS categoria_nombre, c.slug AS categoria_slug
         FROM evento_local e
         LEFT JOIN evento_local_categoria c ON c.id_categoria = e.id_categoria
         WHERE e.id_evento = :id
         LIMIT 1'
    );
    $st->execute([':id' => $id]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function eventos_locales_slug_desde_titulo(PDO $pdo, string $titulo, int $exceptId = 0): string
{
    $slugBase = preg_replace('/[^a-z0-9-]+/', '-', strtolower($titulo));
    $slugBase = trim((string) $slugBase, '-');
    if ($slugBase === '') {
        $slugBase = 'evento';
    }
    $slug = $slugBase;
    $n = 2;
    while (true) {
        $st = $pdo->prepare(
            'SELECT id_evento FROM evento_local WHERE slug = ? AND id_evento <> ? LIMIT 1'
        );
        $st->execute([$slug, $exceptId]);
        if (!$st->fetchColumn()) {
            return $slug;
        }
        $slug = $slugBase . '-' . $n;
        $n++;
        if ($n > 80) {
            return $slugBase . '-' . time();
        }
    }
}

function eventos_locales_procesar_banner(?array $file, string $prefix = 'evtloc_'): array
{
    if ($file === null || !isset($file['error']) || (int) $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'db_url' => null, 'uploaded' => false];
    }
    $res = image_upload_procesar($file, 'img/eventos_locales', $prefix, 1366, 5 * 1024 * 1024);
    if (!$res['ok']) {
        return $res;
    }
    $path = trim((string) ($res['db_url'] ?? ''));
    if ($path === '' || !evento_local_imagen_path_valida($path)) {
        return ['ok' => false, 'msg' => 'Imagen no válida.'];
    }
    return ['ok' => true, 'db_url' => $path, 'uploaded' => true];
}

function eventos_locales_guardar(PDO $pdo, array $data): array
{
    $id = (int) ($data['id_evento'] ?? 0);
    $titulo = trim((string) ($data['titulo'] ?? ''));
    $descripcion = trim((string) ($data['descripcion'] ?? ''));
    $idCategoria = (int) ($data['id_categoria'] ?? 0);
    $fechaInicio = trim((string) ($data['fecha_inicio'] ?? ''));
    $fechaFin = trim((string) ($data['fecha_fin'] ?? ''));
    $fechaEvento = trim((string) ($data['fecha_evento'] ?? ''));
    $lugar = trim((string) ($data['lugar'] ?? ''));
    $organizador = trim((string) ($data['organizador'] ?? ''));
    $estado = trim((string) ($data['estado'] ?? 'publicado'));
    $urlImagen = trim((string) ($data['url_imagen'] ?? ''));
    $urlImagen = ltrim($urlImagen, '/');
    $urlBannerPub = trim((string) ($data['url_banner_publicidad'] ?? ''));
    $urlBannerPub = ltrim($urlBannerPub, '/');
    $lat = evento_local_parse_coord($data['latitud'] ?? null);
    $lng = evento_local_parse_coord($data['longitud'] ?? null);
    $esFestividad = !empty($data['es_festividad']) && (string) $data['es_festividad'] !== '0';
    $mostrarMapa = !empty($data['mostrar_mapa']) && (string) $data['mostrar_mapa'] !== '0';
    $permitirComentarios = !empty($data['permitir_comentarios']) && (string) $data['permitir_comentarios'] !== '0';
    $mostrarPublicador = !empty($data['mostrar_publicador']) && (string) $data['mostrar_publicador'] !== '0';

    $fechaInicio = eventos_locales_normalizar_fecha($fechaInicio);
    $fechaFin = eventos_locales_normalizar_fecha($fechaFin);
    $fechaEvento = eventos_locales_normalizar_fecha($fechaEvento);
    if ($titulo === '' || $fechaInicio === null || $fechaInicio === '') {
        return ['ok' => false, 'msg' => 'Título y disponible desde son obligatorios.'];
    }
    if ($fechaEvento === null || $fechaEvento === '') {
        $fechaEvento = $fechaInicio;
    }
    $mes = null;
    $dia = null;
    if ($esFestividad) {
        $parsed = evento_local_festividad_mes_dia_desde_fecha($fechaEvento !== '' ? $fechaEvento : $fechaInicio);
        if ($parsed === null) {
            return ['ok' => false, 'msg' => 'La fecha del evento no es válida para Festividades.'];
        }
        $mes = $parsed['mes'];
        $dia = $parsed['dia'];
    }
    if (!in_array($estado, ['borrador', 'publicado', 'cancelado'], true)) {
        $estado = 'publicado';
    }
    if ($idCategoria <= 0) {
        return ['ok' => false, 'msg' => 'Seleccione el tipo de evento.'];
    }
    $stCat = $pdo->prepare('SELECT id_categoria FROM evento_local_categoria WHERE id_categoria = :id AND estado = \'activo\' LIMIT 1');
    $stCat->execute([':id' => $idCategoria]);
    if (!$stCat->fetchColumn()) {
        return ['ok' => false, 'msg' => 'Tipo de evento no válido.'];
    }

    $bannerUp = eventos_locales_procesar_banner(isset($_FILES['banner_imagen']) && is_array($_FILES['banner_imagen']) ? $_FILES['banner_imagen'] : null);
    if (!$bannerUp['ok']) {
        return $bannerUp;
    }
    if (!empty($bannerUp['uploaded'])) {
        $urlImagen = (string) $bannerUp['db_url'];
    }

    $bannerPubUp = eventos_locales_procesar_banner(
        isset($_FILES['banner_publicidad']) && is_array($_FILES['banner_publicidad']) ? $_FILES['banner_publicidad'] : null,
        'evtad_'
    );
    if (!$bannerPubUp['ok']) {
        if (!empty($bannerUp['uploaded'])) {
            evento_local_eliminar_imagen((string) $bannerUp['db_url']);
        }
        return $bannerPubUp;
    }
    if (!empty($bannerPubUp['uploaded'])) {
        $urlBannerPub = (string) $bannerPubUp['db_url'];
    }

    if ($urlImagen !== '' && !evento_local_imagen_path_valida($urlImagen)) {
        return ['ok' => false, 'msg' => 'Imagen no válida.'];
    }
    if ($urlBannerPub !== '' && !evento_local_imagen_path_valida($urlBannerPub)) {
        return ['ok' => false, 'msg' => 'Banner de publicidad no válido.'];
    }
    if (($lat !== null || $lng !== null) && !evento_local_coords_validas($lat, $lng)) {
        return ['ok' => false, 'msg' => 'Coordenadas no válidas.'];
    }

    if ($id > 0) {
        $prev = eventos_locales_obtener($pdo, $id);
        if (!$prev) {
            return ['ok' => false, 'msg' => 'Evento no encontrado.'];
        }
        $prevUrl = trim((string) ($prev['url_imagen'] ?? ''));
        $prevBannerPub = trim((string) ($prev['url_banner_publicidad'] ?? ''));
        $mapActualizado = (string) ($data['map_actualizado'] ?? '') === '1';
        if (!$mapActualizado && $lat === null && $lng === null) {
            $lat = evento_local_parse_coord($prev['latitud'] ?? null);
            $lng = evento_local_parse_coord($prev['longitud'] ?? null);
        }
        $st = $pdo->prepare(
            'UPDATE evento_local SET
                titulo = :titulo, descripcion = :descripcion, id_categoria = :id_categoria,
                fecha_inicio = :fecha_inicio, fecha_fin = :fecha_fin, fecha_evento = :fecha_evento, lugar = :lugar,
                organizador = :organizador, url_imagen = :url_imagen, url_banner_publicidad = :url_banner_publicidad,
                latitud = :latitud, longitud = :longitud, mostrar_mapa = :mostrar_mapa,
                permitir_comentarios = :permitir_comentarios, mostrar_publicador = :mostrar_publicador,
                estado = :estado, es_festividad = :es_festividad, mes = :mes, dia = :dia
             WHERE id_evento = :id'
        );
        $st->execute([
            ':titulo' => $titulo,
            ':descripcion' => $descripcion,
            ':id_categoria' => $idCategoria,
            ':fecha_inicio' => $fechaInicio,
            ':fecha_fin' => $fechaFin !== '' && $fechaFin !== null ? $fechaFin : null,
            ':fecha_evento' => $fechaEvento,
            ':lugar' => $lugar,
            ':organizador' => $organizador,
            ':url_imagen' => $urlImagen !== '' ? $urlImagen : null,
            ':url_banner_publicidad' => $urlBannerPub !== '' ? $urlBannerPub : null,
            ':latitud' => $lat,
            ':longitud' => $lng,
            ':mostrar_mapa' => $mostrarMapa ? 1 : 0,
            ':permitir_comentarios' => $permitirComentarios ? 1 : 0,
            ':mostrar_publicador' => $mostrarPublicador ? 1 : 0,
            ':estado' => $estado,
            ':es_festividad' => $esFestividad ? 1 : 0,
            ':mes' => $mes,
            ':dia' => $dia,
            ':id' => $id,
        ]);
        if ($prevUrl !== '' && $prevUrl !== $urlImagen) {
            evento_local_eliminar_imagen($prevUrl);
        }
        if ($prevBannerPub !== '' && $prevBannerPub !== $urlBannerPub) {
            evento_local_eliminar_imagen($prevBannerPub);
        }
        evento_local_cache_invalidar();
        return ['ok' => true, 'msg' => 'Evento actualizado.', 'id_evento' => $id];
    }

    $slug = eventos_locales_slug_desde_titulo($pdo, $titulo);
    $idUsuario = 0;
    if (isset($_SESSION['usuario']['id'])) {
        $idUsuario = (int) $_SESSION['usuario']['id'];
    }
    $st = $pdo->prepare(
        'INSERT INTO evento_local
            (titulo, slug, descripcion, id_categoria, fecha_inicio, fecha_fin, fecha_evento, lugar, organizador,
             url_imagen, url_banner_publicidad, latitud, longitud, mostrar_mapa, permitir_comentarios,
             mostrar_publicador, estado, es_festividad, mes, dia, id_usuario)
         VALUES
            (:titulo, :slug, :descripcion, :id_categoria, :fecha_inicio, :fecha_fin, :fecha_evento, :lugar, :organizador,
             :url_imagen, :url_banner_publicidad, :latitud, :longitud, :mostrar_mapa, :permitir_comentarios,
             :mostrar_publicador, :estado, :es_festividad, :mes, :dia, :id_usuario)'
    );
    $st->execute([
        ':titulo' => $titulo,
        ':slug' => $slug,
        ':descripcion' => $descripcion,
        ':id_categoria' => $idCategoria,
        ':fecha_inicio' => $fechaInicio,
        ':fecha_fin' => $fechaFin !== '' && $fechaFin !== null ? $fechaFin : null,
        ':fecha_evento' => $fechaEvento,
        ':lugar' => $lugar,
        ':organizador' => $organizador,
        ':url_imagen' => $urlImagen !== '' ? $urlImagen : null,
        ':url_banner_publicidad' => $urlBannerPub !== '' ? $urlBannerPub : null,
        ':latitud' => $lat,
        ':longitud' => $lng,
        ':mostrar_mapa' => $mostrarMapa ? 1 : 0,
        ':permitir_comentarios' => $permitirComentarios ? 1 : 0,
        ':mostrar_publicador' => $mostrarPublicador ? 1 : 0,
        ':estado' => $estado,
        ':es_festividad' => $esFestividad ? 1 : 0,
        ':mes' => $mes,
        ':dia' => $dia,
        ':id_usuario' => $idUsuario > 0 ? $idUsuario : null,
    ]);
    $newId = (int) $pdo->lastInsertId();
    evento_local_cache_invalidar();
    return ['ok' => true, 'msg' => $esFestividad ? 'Festividades publicadas.' : 'Evento publicado.', 'id_evento' => $newId];
}

function eventos_locales_suspender(PDO $pdo, int $id): array
{
    if ($id <= 0) {
        return ['ok' => false, 'msg' => 'ID inválido.'];
    }
    $st = $pdo->prepare("UPDATE evento_local SET estado = 'cancelado' WHERE id_evento = :id");
    $st->execute([':id' => $id]);
    if ($st->rowCount() === 0) {
        return ['ok' => false, 'msg' => 'Evento no encontrado.'];
    }
    evento_local_cache_invalidar();
    return ['ok' => true, 'msg' => 'Evento suspendido.'];
}

function eventos_locales_reactivar(PDO $pdo, int $id): array
{
    if ($id <= 0) {
        return ['ok' => false, 'msg' => 'ID inválido.'];
    }
    $st = $pdo->prepare("UPDATE evento_local SET estado = 'publicado' WHERE id_evento = :id");
    $st->execute([':id' => $id]);
    if ($st->rowCount() === 0) {
        return ['ok' => false, 'msg' => 'Evento no encontrado.'];
    }
    evento_local_cache_invalidar();
    return ['ok' => true, 'msg' => 'Evento reactivado.'];
}

function eventos_locales_eliminar(PDO $pdo, int $id): array
{
    if ($id <= 0) {
        return ['ok' => false, 'msg' => 'ID inválido.'];
    }
    $row = eventos_locales_obtener($pdo, $id);
    if (!$row) {
        return ['ok' => false, 'msg' => 'Evento no encontrado.'];
    }
    $st = $pdo->prepare('DELETE FROM evento_local_visita_historial WHERE id_evento = :id');
    $st->execute([':id' => $id]);
    try {
        $st = $pdo->prepare('DELETE FROM evento_local_comentario WHERE id_evento = :id');
        $st->execute([':id' => $id]);
    } catch (Throwable $e) {
        error_log('eventos_locales_eliminar comentarios: ' . $e->getMessage());
    }
    $st = $pdo->prepare('DELETE FROM evento_local WHERE id_evento = :id');
    $st->execute([':id' => $id]);
    if (!empty($row['url_imagen'])) {
        evento_local_eliminar_imagen((string) $row['url_imagen']);
    }
    if (!empty($row['url_banner_publicidad'])) {
        evento_local_eliminar_imagen((string) $row['url_banner_publicidad']);
    }
    evento_local_cache_invalidar();
    return ['ok' => true, 'msg' => 'Evento eliminado.'];
}

function eventos_locales_solicitudes_pendientes(PDO $pdo): array
{
    $st = $pdo->query(
        'SELECT s.*, c.nombre AS categoria_nombre
         FROM evento_local_solicitud s
         LEFT JOIN evento_local_categoria c ON c.id_categoria = s.id_categoria
         WHERE s.estado = \'pendiente\'
         ORDER BY s.fecha_solicitud ASC'
    );
    return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
}

function eventos_locales_aprobar_solicitud(PDO $pdo, int $idSolicitud): array
{
    if ($idSolicitud <= 0) {
        return ['ok' => false, 'msg' => 'ID inválido.'];
    }
    $st = $pdo->prepare(
        'SELECT * FROM evento_local_solicitud WHERE id_solicitud = :id AND estado = \'pendiente\' LIMIT 1'
    );
    $st->execute([':id' => $idSolicitud]);
    $sol = $st->fetch(PDO::FETCH_ASSOC);
    if (!$sol) {
        return ['ok' => false, 'msg' => 'Solicitud no encontrada o ya procesada.'];
    }

    $idCat = (int) ($sol['id_categoria'] ?? 0);
    if ($idCat <= 0) {
        $stDef = $pdo->query('SELECT id_categoria FROM evento_local_categoria WHERE estado = \'activo\' ORDER BY nombre ASC LIMIT 1');
        $idCat = (int) ($stDef->fetchColumn() ?: 0);
    }

    $slugBase = preg_replace('/[^a-z0-9-]+/', '-', strtolower((string) $sol['titulo']));
    $slugBase = trim((string) $slugBase, '-');
    if ($slugBase === '') {
        $slugBase = 'evento';
    }
    $slug = $slugBase . '-' . time();

    $pdo->beginTransaction();
    try {
        $mostrarMapa = !isset($sol['mostrar_mapa']) || (string) $sol['mostrar_mapa'] === ''
            ? 1
            : ((int) $sol['mostrar_mapa'] === 1 ? 1 : 0);
        $permitirComentarios = isset($sol['permitir_comentarios']) && (int) $sol['permitir_comentarios'] === 1 ? 1 : 0;
        $mostrarPublicador = isset($sol['mostrar_publicador']) && (int) $sol['mostrar_publicador'] === 1 ? 1 : 0;
        $fechaEventoSol = trim((string) ($sol['fecha_evento'] ?? ''));
        if ($fechaEventoSol === '') {
            $fechaEventoSol = (string) ($sol['fecha_inicio'] ?? '');
        }

        $ins = $pdo->prepare(
            'INSERT INTO evento_local
                (titulo, slug, descripcion, id_categoria, fecha_inicio, fecha_fin, fecha_evento, lugar, organizador, id_usuario,
                 url_imagen, url_banner_publicidad, latitud, longitud, mostrar_mapa, permitir_comentarios, mostrar_publicador, estado)
             VALUES
                (:titulo, :slug, :descripcion, :id_categoria, :fecha_inicio, :fecha_fin, :fecha_evento, :lugar, :organizador, :id_usuario,
                 :url_imagen, :url_banner_publicidad, :latitud, :longitud, :mostrar_mapa, :permitir_comentarios, :mostrar_publicador, \'publicado\')'
        );
        $ins->execute([
            ':titulo' => $sol['titulo'],
            ':slug' => $slug,
            ':descripcion' => $sol['descripcion'],
            ':id_categoria' => $idCat > 0 ? $idCat : null,
            ':fecha_inicio' => $sol['fecha_inicio'],
            ':fecha_fin' => $sol['fecha_fin'] ?: null,
            ':fecha_evento' => $fechaEventoSol !== '' ? $fechaEventoSol : null,
            ':lugar' => $sol['lugar'],
            ':organizador' => $sol['organizador'],
            ':id_usuario' => !empty($sol['id_usuario']) ? (int) $sol['id_usuario'] : null,
            ':url_imagen' => $sol['url_imagen'] ?? null,
            ':url_banner_publicidad' => $sol['url_banner_publicidad'] ?? null,
            ':latitud' => $sol['latitud'] ?? null,
            ':longitud' => $sol['longitud'] ?? null,
            ':mostrar_mapa' => $mostrarMapa,
            ':permitir_comentarios' => $permitirComentarios,
            ':mostrar_publicador' => $mostrarPublicador,
        ]);
        $upd = $pdo->prepare(
            "UPDATE evento_local_solicitud SET estado = 'aprobada' WHERE id_solicitud = :id"
        );
        $upd->execute([':id' => $idSolicitud]);
        $pdo->commit();
        evento_local_cache_invalidar();
        return ['ok' => true, 'msg' => 'Solicitud aprobada y evento publicado.'];
    } catch (Throwable $e) {
        $pdo->rollBack();
        error_log('eventos_locales_aprobar_solicitud: ' . $e->getMessage());
        return ['ok' => false, 'msg' => 'No se pudo aprobar la solicitud.'];
    }
}

function eventos_locales_rechazar_solicitud(PDO $pdo, int $idSolicitud): array
{
    if ($idSolicitud <= 0) {
        return ['ok' => false, 'msg' => 'ID inválido.'];
    }
    $st = $pdo->prepare(
        "UPDATE evento_local_solicitud SET estado = 'rechazada'
         WHERE id_solicitud = :id AND estado = 'pendiente'"
    );
    $st->execute([':id' => $idSolicitud]);
    if ($st->rowCount() === 0) {
        return ['ok' => false, 'msg' => 'Solicitud no encontrada o ya procesada.'];
    }
    return ['ok' => true, 'msg' => 'Solicitud rechazada.'];
}
