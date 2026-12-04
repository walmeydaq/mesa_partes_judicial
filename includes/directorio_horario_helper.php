<?php
declare(strict_types=1);

function directorio_dia_semana_es(DateTimeInterface $fecha): string
{
    $map = [
        1 => 'Lunes',
        2 => 'Martes',
        3 => 'Miércoles',
        4 => 'Jueves',
        5 => 'Viernes',
        6 => 'Sábado',
        7 => 'Domingo',
    ];
    return $map[(int) $fecha->format('N')] ?? 'Lunes';
}

function directorio_afiliado_tiene_horarios(PDO $pdo, int $idAfiliado): bool
{
    if ($idAfiliado <= 0) {
        return false;
    }
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM directorio_afiliado_horarios
         WHERE id_afiliado = ? AND estado = 'activo'"
    );
    $stmt->execute([$idAfiliado]);
    return (int) $stmt->fetchColumn() > 0;
}

function directorio_afiliado_en_horario_activo(PDO $pdo, int $idAfiliado, ?DateTimeInterface $ahora = null): bool
{
    if ($idAfiliado <= 0) {
        return false;
    }
    if (!directorio_afiliado_tiene_horarios($pdo, $idAfiliado)) {
        return true;
    }

    $tz = new DateTimeZone(defined('APP_TIMEZONE') ? APP_TIMEZONE : 'America/Lima');
    $fecha = $ahora instanceof DateTimeInterface
        ? DateTimeImmutable::createFromInterface($ahora)
        : new DateTimeImmutable('now', $tz);
    $dia = directorio_dia_semana_es($fecha);
    $horaActual = $fecha->format('H:i:s');

    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM directorio_afiliado_horarios
         WHERE id_afiliado = ?
           AND estado = 'activo'
           AND dia_semana = ?
           AND hora_inicio <= ?
           AND hora_fin >= ?"
    );
    $stmt->execute([$idAfiliado, $dia, $horaActual, $horaActual]);
    return (int) $stmt->fetchColumn() > 0;
}

function directorio_slugify(string $text): string
{
    $text = mb_strtolower(trim($text), 'UTF-8');
    $text = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text) ?: $text;
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    $text = trim($text, '-');
    return $text !== '' ? $text : 'afiliado';
}

/** Slugs reservados por rutas del portal (no pueden usarse como perfil de afiliado). */
function directorio_afiliado_slugs_reservados(): array
{
    static $reservados = null;
    if ($reservados !== null) {
        return $reservados;
    }

    $rutas = [
        'admin', 'afiliado', 'afiliate', 'carrito', 'catalogo', 'categoria', 'comunidad',
        'contacto', 'cuenta', 'directorio', 'eventos', 'guia_turistica', 'conoce_chincha',
        'historia_chincha',
        'login', 'noticias', 'producto', 'registro', 'sorteos', 'completar_datos',
        'pedido_previo', 'pedido_pago', 'pedido_confirmado', 'publicar_evento',
        'recuperar_clave', 'registrar_cita', 'models', 'modules', 'core', 'includes',
        'themes', 'js', 'img', 'vendor',
    ];

    $docRoot = dirname(__DIR__);
    if (is_dir($docRoot)) {
        foreach (glob($docRoot . '/*.php') ?: [] as $phpFile) {
            $rutas[] = basename($phpFile, '.php');
        }
    }

    $reservados = array_values(array_unique(array_filter(array_map(
        static fn(string $s): string => directorio_slugify($s),
        $rutas
    ))));

    return $reservados;
}

function directorio_afiliado_slug_reservado(string $slug): bool
{
    $slug = directorio_slugify($slug);
    if ($slug === '') {
        return true;
    }
    return in_array($slug, directorio_afiliado_slugs_reservados(), true);
}

/** URL pública del perfil de afiliado: /{slug}/ */
function directorio_afiliado_public_url(string $slug): string
{
    $slug = trim($slug);
    if ($slug === '') {
        return '';
    }
    return '/' . rawurlencode($slug) . '/';
}

/** Indica si el slug ya está asignado a otro afiliado. */
function directorio_afiliado_slug_en_uso(PDO $pdo, string $slug, ?int $excludeId = null): bool
{
    $slug = directorio_slugify($slug);
    if ($slug === '') {
        return false;
    }
    $sql = 'SELECT id_afiliado FROM directorio_afiliados WHERE slug = ?';
    $params = [$slug];
    if ($excludeId !== null && $excludeId > 0) {
        $sql .= ' AND id_afiliado != ?';
        $params[] = $excludeId;
    }
    $sql .= ' LIMIT 1';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return (bool) $stmt->fetchColumn();
}

/**
 * Valida slug manual: formato, reservado y único.
 *
 * @throws InvalidArgumentException
 */
function directorio_afiliado_slug_validar(PDO $pdo, string $slugRaw, ?int $excludeId = null): string
{
    $slug = directorio_slugify($slugRaw);
    if ($slug === '') {
        throw new InvalidArgumentException('Slug inválido');
    }
    if (directorio_afiliado_slug_reservado($slug)) {
        throw new InvalidArgumentException('El slug está reservado por el sistema. Elija otro.');
    }
    if (directorio_afiliado_slug_en_uso($pdo, $slug, $excludeId)) {
        throw new InvalidArgumentException('El slug ya está en uso. Elija otro.');
    }
    return $slug;
}

function directorio_slug_unico(PDO $pdo, string $base, ?int $excludeId = null): string
{
    $slug = directorio_slugify($base);
    $candidate = $slug;
    $n = 1;
    while (true) {
        if (!directorio_afiliado_slug_reservado($candidate) && !directorio_afiliado_slug_en_uso($pdo, $candidate, $excludeId)) {
            return $candidate;
        }
        $n++;
        $candidate = $slug . '-' . $n;
    }
}

function directorio_imagen_url(?string $path, string $fallback = '/img/imagen-no-disponible.webp'): string
{
    $path = trim((string) $path);
    if ($path === '') {
        return $fallback;
    }
    if (preg_match('/^https?:\/\//i', $path)) {
        return $path;
    }
    return '/' . ltrim(str_replace('\\', '/', $path), '/');
}

function directorio_afiliado_promedio_valoracion(PDO $pdo, int $idAfiliado): ?float
{
    $stmt = $pdo->prepare(
        "SELECT AVG(puntuacion) FROM directorio_afiliado_valoracion
         WHERE id_afiliado = ? AND estado = 'activo'"
    );
    $stmt->execute([$idAfiliado]);
    $avg = $stmt->fetchColumn();
    return ($avg !== false && $avg !== null) ? round((float) $avg, 1) : null;
}

function directorio_render_estrellas_calificacion(?float $promedio): string
{
    $starsHtml = '';

    if ($promedio === null) {
        for ($i = 0; $i < 5; $i++) {
            $starsHtml .= '<i class="fa-regular fa-star dir-card__star dir-card__star--empty" aria-hidden="true"></i>';
        }

        return '<div class="dir-card__rating dir-card__rating--empty" aria-label="Sin calificación">'
            . '<span class="dir-card__rating-stars">' . $starsHtml . '</span>'
            . '<span class="dir-card__rating-label">Sin calificación</span>'
            . '</div>';
    }

    $score = max(0.0, min(5.0, round($promedio, 1)));
    $full = (int) floor($score);
    $dec = $score - $full;
    $half = ($dec >= 0.25 && $dec < 0.75) ? 1 : 0;
    if ($dec >= 0.75) {
        $full++;
        $half = 0;
    }
    $empty = max(0, 5 - $full - $half);

    for ($i = 0; $i < $full; $i++) {
        $starsHtml .= '<i class="fa-solid fa-star dir-card__star dir-card__star--full" aria-hidden="true"></i>';
    }
    if ($half === 1) {
        $starsHtml .= '<i class="fa-solid fa-star-half-stroke dir-card__star dir-card__star--half" aria-hidden="true"></i>';
    }
    for ($i = 0; $i < $empty; $i++) {
        $starsHtml .= '<i class="fa-regular fa-star dir-card__star dir-card__star--empty" aria-hidden="true"></i>';
    }

    $label = number_format($score, 1, '.', '');

    return '<div class="dir-card__rating" aria-label="' . htmlspecialchars($label . ' de 5 estrellas', ENT_QUOTES, 'UTF-8') . '">'
        . '<span class="dir-card__rating-stars">' . $starsHtml . '</span>'
        . '<span class="dir-card__rating-label">' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</span>'
        . '</div>';
}

function directorio_registrar_visita(PDO $pdo, int $idAfiliado, ?int $idUsuario = null): ?array
{
    require_once __DIR__ . '/visita_helper.php';
    if ($idUsuario === null) {
        $idUsuario = visita_usuario_sesion_id();
    }
    return visita_registrar_afiliado($pdo, $idAfiliado, $idUsuario);
}

function directorio_format_visitas_label(int $visitas): string
{
    return $visitas . ' visita' . ($visitas === 1 ? '' : 's');
}

function directorio_afiliado_tiene_coordenadas(mixed $lat, mixed $lng): bool
{
    if ($lat === null || $lng === null || $lat === '' || $lng === '') {
        return false;
    }
    $lat = (float) $lat;
    $lng = (float) $lng;

    return is_finite($lat) && is_finite($lng) && !($lat === 0.0 && $lng === 0.0);
}

/**
 * @param array<string,mixed> $planFeatures
 * @param array<string,mixed> $row
 */
function directorio_afiliado_tiene_mapa_perfil(array $planFeatures, array $row): bool
{
    if (empty($planFeatures['mapa'])) {
        return false;
    }

    $lat = !empty($planFeatures['ubicacion']) ? ($row['latitud'] ?? null) : null;
    $lng = !empty($planFeatures['ubicacion']) ? ($row['longitud'] ?? null) : null;
    if (directorio_afiliado_tiene_coordenadas($lat, $lng)) {
        return true;
    }

    if (!empty($planFeatures['ubicacion'])) {
        return trim((string) ($row['direccion'] ?? '')) !== '';
    }

    return false;
}

/**
 * @param list<int> $idsAfiliado
 * @return array{
 *   promedios: array<int, float|null>,
 *   favoritos_count: array<int, int>,
 *   favoritos_usuario: array<int, bool>,
 *   tiene_horarios: array<int, bool>,
 *   abierto_ahora: array<int, bool>
 * }
 */
function directorio_afiliado_card_batch_context(
    PDO $pdo,
    array $idsAfiliado,
    ?int $idUsuario = null,
    ?DateTimeInterface $ahora = null
): array {
    $ids = array_values(array_unique(array_filter(array_map('intval', $idsAfiliado), static fn(int $id): bool => $id > 0)));
    $context = [
        'promedios' => [],
        'favoritos_count' => [],
        'favoritos_usuario' => [],
        'tiene_horarios' => [],
        'abierto_ahora' => [],
    ];

    if ($ids === []) {
        return $context;
    }

    $placeholders = implode(',', array_fill(0, count($ids), '?'));

    $stProm = $pdo->prepare(
        "SELECT id_afiliado, AVG(puntuacion) AS promedio
         FROM directorio_afiliado_valoracion
         WHERE id_afiliado IN ($placeholders) AND estado = 'activo'
         GROUP BY id_afiliado"
    );
    $stProm->execute($ids);
    while ($promRow = $stProm->fetch(PDO::FETCH_ASSOC)) {
        $idProm = (int) ($promRow['id_afiliado'] ?? 0);
        if ($idProm <= 0) {
            continue;
        }
        $avg = $promRow['promedio'];
        $context['promedios'][$idProm] = ($avg !== false && $avg !== null)
            ? round((float) $avg, 1)
            : null;
    }

    $stFavCount = $pdo->prepare(
        "SELECT id_afiliado, COUNT(*) AS total
         FROM directorio_afiliado_favorito
         WHERE id_afiliado IN ($placeholders)
         GROUP BY id_afiliado"
    );
    $stFavCount->execute($ids);
    while ($favRow = $stFavCount->fetch(PDO::FETCH_ASSOC)) {
        $idFav = (int) ($favRow['id_afiliado'] ?? 0);
        if ($idFav > 0) {
            $context['favoritos_count'][$idFav] = (int) ($favRow['total'] ?? 0);
        }
    }

    if ($idUsuario !== null && $idUsuario > 0) {
        $favParams = array_merge($ids, [$idUsuario]);
        $stUserFav = $pdo->prepare(
            "SELECT id_afiliado FROM directorio_afiliado_favorito
             WHERE id_afiliado IN ($placeholders) AND id_usuario = ?"
        );
        $stUserFav->execute($favParams);
        while ($userFavRow = $stUserFav->fetch(PDO::FETCH_ASSOC)) {
            $idUserFav = (int) ($userFavRow['id_afiliado'] ?? 0);
            if ($idUserFav > 0) {
                $context['favoritos_usuario'][$idUserFav] = true;
            }
        }
    }

    $stTieneHor = $pdo->prepare(
        "SELECT DISTINCT id_afiliado
         FROM directorio_afiliado_horarios
         WHERE id_afiliado IN ($placeholders) AND estado = 'activo'"
    );
    $stTieneHor->execute($ids);
    while ($horRow = $stTieneHor->fetch(PDO::FETCH_ASSOC)) {
        $idHor = (int) ($horRow['id_afiliado'] ?? 0);
        if ($idHor > 0) {
            $context['tiene_horarios'][$idHor] = true;
        }
    }

    $tz = new DateTimeZone(defined('APP_TIMEZONE') ? APP_TIMEZONE : 'America/Lima');
    $fecha = $ahora instanceof DateTimeInterface
        ? DateTimeImmutable::createFromInterface($ahora)
        : new DateTimeImmutable('now', $tz);
    $dia = directorio_dia_semana_es($fecha);
    $horaActual = $fecha->format('H:i:s');

    $horParams = array_merge($ids, [$dia, $horaActual, $horaActual]);
    $stAbierto = $pdo->prepare(
        "SELECT DISTINCT id_afiliado
         FROM directorio_afiliado_horarios
         WHERE id_afiliado IN ($placeholders)
           AND estado = 'activo'
           AND dia_semana = ?
           AND hora_inicio <= ?
           AND hora_fin >= ?"
    );
    $stAbierto->execute($horParams);
    while ($abiertoRow = $stAbierto->fetch(PDO::FETCH_ASSOC)) {
        $idAbierto = (int) ($abiertoRow['id_afiliado'] ?? 0);
        if ($idAbierto > 0) {
            $context['abierto_ahora'][$idAbierto] = true;
        }
    }

    return $context;
}

function directorio_afiliado_abierto_desde_context(int $idAfiliado, array $batchContext): bool
{
    if ($idAfiliado <= 0) {
        return false;
    }
    if (empty($batchContext['tiene_horarios'][$idAfiliado])) {
        return true;
    }

    return !empty($batchContext['abierto_ahora'][$idAfiliado]);
}

/**
 * @param array<string,mixed> $row
 * @param array<string,mixed>|null $batchContext
 * @return array<string,mixed>
 */
function directorio_formatear_afiliado_card(PDO $pdo, array $row, ?int $idUsuario = null, ?array $batchContext = null): array
{
    require_once __DIR__ . '/directorio_plan_helper.php';
    require_once __DIR__ . '/directorio_social_helper.php';

    $idAfiliado = (int) ($row['id_afiliado'] ?? 0);
    $planFeatures = directorio_afiliado_plan_features($pdo, $row);
    $mostrarHorario = !empty($planFeatures['horarios']);

    if (is_array($batchContext)) {
        $abierto = $mostrarHorario && directorio_afiliado_abierto_desde_context($idAfiliado, $batchContext);
        $promedio = $batchContext['promedios'][$idAfiliado] ?? null;
        $esFavorito = !empty($batchContext['favoritos_usuario'][$idAfiliado]);
        $favoritosCount = (int) ($batchContext['favoritos_count'][$idAfiliado] ?? 0);
    } else {
        $abierto = $mostrarHorario && directorio_afiliado_en_horario_activo($pdo, $idAfiliado);
        $promedio = directorio_afiliado_promedio_valoracion($pdo, $idAfiliado);

        $esFavorito = false;
        if ($idUsuario !== null && $idUsuario > 0) {
            $st = $pdo->prepare(
                'SELECT 1 FROM directorio_afiliado_favorito WHERE id_afiliado = ? AND id_usuario = ? LIMIT 1'
            );
            $st->execute([$idAfiliado, $idUsuario]);
            $esFavorito = (bool) $st->fetchColumn();
        }

        $stFavCount = $pdo->prepare('SELECT COUNT(*) FROM directorio_afiliado_favorito WHERE id_afiliado = ?');
        $stFavCount->execute([$idAfiliado]);
        $favoritosCount = (int) $stFavCount->fetchColumn();
    }

    $detalle = trim((string) ($row['detalle'] ?? ''));
    if (mb_strlen($detalle) > 140) {
        $detalle = mb_substr($detalle, 0, 137, 'UTF-8') . '...';
    }

    $slug = (string) ($row['slug'] ?? '');
    $esBusquedaInternet = directorio_afiliado_es_busqueda_internet($row);
    $perfilPublico = !$esBusquedaInternet && !empty($planFeatures['perfil_publico']);
    $url = $perfilPublico ? directorio_afiliado_public_url($slug) : '';
    $urlFuente = $esBusquedaInternet ? trim((string) ($row['url_fuente'] ?? '')) : '';

    $logoPath = null;
    if (!empty($planFeatures['logotipo'])) {
        $logoPath = $row['logotipo'] ?? null;
    }
    if ($logoPath === null && !empty($planFeatures['portada'])) {
        $logoPath = $row['imagen_portada'] ?? null;
    }

    return [
        'id_afiliado' => $idAfiliado,
        'nombre_comercial' => (string) ($row['nombre_comercial'] ?? ''),
        'slug' => $slug,
        'url' => $url,
        'sin_perfil_publico' => !$perfilPublico,
        'plan_features' => $planFeatures,
        'plan_slug' => $esBusquedaInternet ? '' : (string) ($row['plan_slug'] ?? ''),
        'plan_nombre' => $esBusquedaInternet ? '' : (string) ($row['plan_nombre'] ?? ''),
        'plan_orden' => (int) ($row['plan_orden'] ?? 0),
        'plan_max_fotos' => (int) ($row['plan_max_fotos'] ?? 3),
        'detalle' => $detalle,
        'logotipo' => directorio_imagen_url($logoPath),
        'rubro' => (string) ($row['rubro_nombre'] ?? ''),
        'rubro_slug' => (string) ($row['rubro_slug'] ?? ''),
        'rubro_icono' => (string) ($row['rubro_icono'] ?? 'fa-store'),
        'verificado' => !$esBusquedaInternet && (int) ($row['verificado'] ?? 0) === 1,
        'es_busqueda_internet' => $esBusquedaInternet,
        'url_fuente' => $urlFuente,
        'recomendado' => !$esBusquedaInternet && (int) ($row['recomendado'] ?? $row['destacado'] ?? 0) === 1,
        'destacado' => !$esBusquedaInternet && (int) ($row['recomendado'] ?? $row['destacado'] ?? 0) === 1,
        'abierto' => $abierto,
        'mostrar_horario' => $mostrarHorario,
        'estado_texto' => $mostrarHorario ? ($abierto ? 'Abierto Ahora' : 'Cerrado') : '',
        'visitas' => (int) ($row['visitas'] ?? 0),
        'visitas_texto' => directorio_format_visitas_label((int) ($row['visitas'] ?? 0)),
        'promedio_valoracion' => !empty($planFeatures['comentarios']) ? $promedio : null,
        'valoracion_texto' => !empty($planFeatures['comentarios']) && $promedio !== null
            ? number_format($promedio, 1) . ' estrellas'
            : 'Sin Calificación',
        'es_favorito' => $esFavorito,
        'favoritos_count' => $favoritosCount,
        'whatsapp' => !empty($planFeatures['whatsapp_celular']) ? (string) ($row['whatsapp'] ?? '') : '',
        'celular' => !empty($planFeatures['whatsapp_celular']) ? (string) ($row['celular'] ?? '') : '',
        'correo' => !empty($planFeatures['datos_contacto']) ? (string) ($row['correo'] ?? '') : '',
        'facebook' => !empty($planFeatures['datos_contacto']) ? trim((string) ($row['facebook'] ?? '')) : '',
        'instagram' => !empty($planFeatures['datos_contacto']) ? trim((string) ($row['instagram'] ?? '')) : '',
        'tiktok' => !empty($planFeatures['datos_contacto']) ? trim((string) ($row['tiktok'] ?? '')) : '',
        'youtube' => !empty($planFeatures['datos_contacto']) ? trim((string) ($row['youtube'] ?? '')) : '',
        'linkedin' => !empty($planFeatures['datos_contacto']) ? trim((string) ($row['linkedin'] ?? '')) : '',
        'enlace_externo' => !empty($planFeatures['datos_contacto']) ? trim((string) ($row['enlace_externo'] ?? '')) : '',
        'redes_sociales' => directorio_afiliado_redes_lista($planFeatures, $row),
        'direccion' => !empty($planFeatures['ubicacion']) ? trim((string) ($row['direccion'] ?? '')) : '',
        'tiene_mapa' => directorio_afiliado_tiene_mapa_perfil($planFeatures, $row),
        'latitud' => !empty($planFeatures['ubicacion']) ? ($row['latitud'] ?? null) : null,
        'longitud' => !empty($planFeatures['ubicacion']) ? ($row['longitud'] ?? null) : null,
        'fecha_actualizacion' => (string) ($row['fecha_actualizacion'] ?? ''),
        'fecha_actualizacion_texto' => portal_format_fecha_actualizacion($row['fecha_actualizacion'] ?? null, false),
    ];
}

function directorio_afiliado_select_base(): string
{
    return "SELECT a.*,
            r.nombre AS rubro_nombre,
            r.slug AS rubro_slug,
            r.icono AS rubro_icono,
            d.nombre AS distrito_nombre,
            p.nombre AS plan_nombre,
            p.slug AS plan_slug,
            p.orden AS plan_orden,
            p.max_fotos AS plan_max_fotos,
            p.caracteristicas_json
            FROM directorio_afiliados a
            LEFT JOIN directorio_rubro r ON r.id_rubro = a.id_rubro
            LEFT JOIN distritos d ON d.id_distrito = a.id_distrito
            LEFT JOIN directorio_plan p ON p.id_plan = a.id_plan";
}

/**
 * Proyección liviana para marcadores del mapa (popup DirMapPopup).
 */
function directorio_afiliado_select_mapa(): string
{
    return "SELECT a.id_afiliado, a.nombre_comercial, a.slug, a.latitud, a.longitud,
            a.imagen_portada, a.logotipo, a.direccion, a.whatsapp, a.celular,
            r.nombre AS rubro_nombre,
            p.slug AS plan_slug,
            p.caracteristicas_json
            FROM directorio_afiliados a
            LEFT JOIN directorio_rubro r ON r.id_rubro = a.id_rubro
            LEFT JOIN directorio_plan p ON p.id_plan = a.id_plan";
}

/**
 * Ítem de mapa compatible con DirMapPopup (sin HTML de card ni campos pesados).
 *
 * @param array<string, mixed> $row
 * @param array<string, mixed>|null $batchContext
 * @return array<string, mixed>
 */
function directorio_formatear_afiliado_mapa(array $row, ?array $batchContext = null): array
{
    $idAfiliado = (int) ($row['id_afiliado'] ?? 0);
    $planFeatures = directorio_plan_caracteristicas($row);
    $slug = (string) ($row['slug'] ?? '');
    $esBusquedaInternet = directorio_afiliado_es_busqueda_internet($row);
    $perfilPublico = !$esBusquedaInternet && !empty($planFeatures['perfil_publico']);
    $url = $perfilPublico ? directorio_afiliado_public_url($slug) : '';

    $logoPath = null;
    if (!empty($planFeatures['logotipo'])) {
        $logoPath = $row['logotipo'] ?? null;
    }
    if ($logoPath === null && !empty($planFeatures['portada'])) {
        $logoPath = $row['imagen_portada'] ?? null;
    }

    $portadaPath = trim((string) ($row['imagen_portada'] ?? ''));
    $lat = isset($row['latitud']) ? (float) $row['latitud'] : 0.0;
    $lng = isset($row['longitud']) ? (float) $row['longitud'] : 0.0;
    $abierto = $batchContext !== null
        ? directorio_afiliado_abierto_desde_context($idAfiliado, $batchContext)
        : false;

    return [
        'id_afiliado' => $idAfiliado,
        'nombre_comercial' => (string) ($row['nombre_comercial'] ?? ''),
        'slug' => $slug,
        'url' => $url,
        'plan_features' => $planFeatures,
        'abierto' => $abierto,
        'logotipo' => directorio_imagen_url($logoPath),
        'imagen_portada' => $portadaPath !== '' ? directorio_imagen_url($portadaPath) : '',
        'rubro' => (string) ($row['rubro_nombre'] ?? ''),
        'whatsapp' => !empty($planFeatures['whatsapp_celular']) ? (string) ($row['whatsapp'] ?? '') : '',
        'celular' => !empty($planFeatures['whatsapp_celular']) ? (string) ($row['celular'] ?? '') : '',
        'direccion' => !empty($planFeatures['ubicacion']) ? trim((string) ($row['direccion'] ?? '')) : '',
        'latitud' => $lat,
        'longitud' => $lng,
    ];
}

function directorio_afiliado_es_busqueda_internet(array $row): bool
{
    return (($row['origen_listado'] ?? '') === 'busqueda_internet');
}

function directorio_afiliado_etiqueta_busqueda_internet(): string
{
    return 'Buscado en Internet con IA';
}

function directorio_afiliado_sql_solo_oficiales(string $alias = 'a'): string
{
    return $alias . ".origen_listado = 'directorio'";
}

function directorio_bi_order_sql_con_origen(string $inner): string
{
    $inner = trim($inner);
    if ($inner === '') {
        $inner = 'a.nombre_comercial ASC';
    }
    return "CASE WHEN COALESCE(a.origen_listado, 'directorio') = 'busqueda_internet' THEN 1 ELSE 0 END ASC, "
        . $inner;
}

/**
 * Orden por defecto: listados oficiales primero, luego internet; recomendados, plan y visitas.
 */
function directorio_afiliado_order_sql_default(): string
{
    return directorio_bi_order_sql_con_origen(
        'a.recomendado DESC, '
        . 'CASE WHEN a.recomendado = 1 THEN a.visitas ELSE NULL END DESC, '
        . 'CASE WHEN a.recomendado = 0 THEN COALESCE(p.orden, 9999) ELSE NULL END ASC, '
        . 'CASE WHEN a.recomendado = 0 THEN a.visitas ELSE NULL END DESC, '
        . 'a.nombre_comercial ASC'
    );
}
