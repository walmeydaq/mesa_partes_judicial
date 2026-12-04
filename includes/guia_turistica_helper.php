<?php
declare(strict_types=1);

function guia_imagen_dir(): string
{
    return 'img/guia_turistica';
}

function guia_galeria_dir(): string
{
    return guia_imagen_dir() . '/galeria';
}

function guia_imagen_url(?string $path): string
{
    $path = trim((string) $path);
    if ($path === '') {
        return '/img/imagen-no-disponible.webp';
    }
    if (preg_match('#^https?://#i', $path)) {
        return $path;
    }
    return '/' . ltrim(str_replace('\\', '/', $path), '/');
}

function guia_tipo_label(string $tipo): string
{
    return match ($tipo) {
        'arqueologico' => 'Arqueológico',
        'comercial' => 'Gastronómico',
        'estatal' => 'Estatal',
        'otro' => 'Otro',
        default => 'Turismo',
    };
}

function guia_punto_public_url(string $slug): string
{
    if (!function_exists('site_url')) {
        require_once __DIR__ . '/url_helper.php';
    }
    $slug = trim($slug);
    if ($slug === '') {
        return site_url('guia_turistica');
    }
    return site_url('guia_turistica/' . rawurlencode($slug));
}

function guia_slugify(string $text): string
{
    $text = mb_strtolower(trim($text), 'UTF-8');
    $text = preg_replace('/[^a-z0-9\s-]/u', '', $text) ?? '';
    $text = preg_replace('/[\s-]+/', '-', $text) ?? '';
    return trim($text, '-') ?: 'punto';
}

/**
 * Extrae el ID de video de una URL de YouTube válida.
 */
function guia_youtube_extraer_id(string $url): ?string
{
    $url = trim($url);
    if ($url === '') {
        return null;
    }

    if (preg_match('/^[a-zA-Z0-9_-]{11}$/', $url)) {
        return $url;
    }

    if (preg_match(
        '#(?:youtube\.com/(?:watch\?(?:[^&]*&)*v=|embed/|shorts/|live/)|youtu\.be/|youtube-nocookie\.com/embed/|m\.youtube\.com/watch\?(?:[^&]*&)*v=)([a-zA-Z0-9_-]{11})#i',
        $url,
        $m
    )) {
        return $m[1];
    }

    $query = parse_url($url, PHP_URL_QUERY);
    if (is_string($query) && $query !== '') {
        parse_str($query, $params);
        $id = (string) ($params['v'] ?? '');
        if (preg_match('/^[a-zA-Z0-9_-]{11}$/', $id)) {
            return $id;
        }
    }

    return null;
}

function guia_youtube_normalizar(?string $url): ?string
{
    $id = guia_youtube_extraer_id((string) $url);
    if ($id === null) {
        return null;
    }
    return 'https://www.youtube.com/watch?v=' . $id;
}

function guia_youtube_embed_url(?string $url): ?string
{
    $id = guia_youtube_extraer_id((string) $url);
    if ($id === null) {
        return null;
    }
    return 'https://www.youtube-nocookie.com/embed/' . $id . '?rel=0&modestbranding=1';
}

function guia_youtube_watch_url(?string $url): ?string
{
    return guia_youtube_normalizar($url);
}

/**
 * Hosts permitidos para enlaces Google Maps / Street View / vista 360°.
 */
function guia_maps_360_host_permitido(?string $host): bool
{
    $host = strtolower(trim((string) $host));
    if ($host === '') {
        return false;
    }
    $permitidos = [
        'google.com',
        'www.google.com',
        'maps.google.com',
        'www.maps.google.com',
        'google.com.pe',
        'www.google.com.pe',
        'maps.app.goo.gl',
        'goo.gl',
        'www.goo.gl',
    ];
    if (in_array($host, $permitidos, true)) {
        return true;
    }
    return (bool) preg_match('/^(?:[\w-]+\.)*google\.(?:com|com\.[a-z]{2}|co\.[a-z]{2})$/i', $host);
}

/**
 * Sigue redirecciones de enlaces cortos maps.app.goo.gl / goo.gl.
 */
function guia_maps_360_seguir_redirect(string $url): string
{
    $url = trim($url);
    if ($url === '' || !function_exists('curl_init')) {
        return $url;
    }
    $parts = parse_url($url);
    $host = strtolower((string) ($parts['host'] ?? ''));
    if (!in_array($host, ['maps.app.goo.gl', 'goo.gl', 'www.goo.gl'], true)) {
        return $url;
    }

    $ch = curl_init($url);
    if ($ch === false) {
        return $url;
    }
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 6,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_USERAGENT => 'Mozilla/5.0 (compatible; ChinchaGuia/1.0)',
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_HTTPHEADER => ['Accept: text/html'],
    ]);
    curl_exec($ch);
    $final = curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if (!is_string($final) || $final === '' || $code >= 400) {
        return $url;
    }
    return $final;
}

/**
 * Valida y normaliza un enlace de Google Maps / Street View / 360°.
 * Acepta maps.app.goo.gl, /maps/@…, /maps/embed… y enlaces Share.
 */
function guia_maps_360_normalizar(?string $url): ?string
{
    $url = trim((string) $url);
    if ($url === '') {
        return null;
    }
    if (!preg_match('#^https?://#i', $url)) {
        $url = 'https://' . ltrim($url, '/');
    }
    if (filter_var($url, FILTER_VALIDATE_URL) === false) {
        return null;
    }
    $parts = parse_url($url);
    if (!is_array($parts) || empty($parts['host']) || !guia_maps_360_host_permitido((string) $parts['host'])) {
        return null;
    }

    $resolved = guia_maps_360_seguir_redirect($url);
    $partsRes = parse_url($resolved);
    if (!is_array($partsRes) || empty($partsRes['host']) || !guia_maps_360_host_permitido((string) $partsRes['host'])) {
        return null;
    }

    $path = (string) ($partsRes['path'] ?? '');
    $query = (string) ($partsRes['query'] ?? '');
    $esMaps = str_contains($path, '/maps')
        || str_contains($path, '/@')
        || str_starts_with(strtolower((string) $partsRes['host']), 'maps.')
        || str_contains($query, 'layer=c')
        || str_contains($query, 'output=svembed')
        || str_contains($query, 'pb=');
    if (!$esMaps && !in_array(strtolower((string) $partsRes['host']), ['maps.app.goo.gl', 'goo.gl', 'www.goo.gl'], true)) {
        return null;
    }

    $clean = $resolved;
    if (strlen($clean) > 1024) {
        $clean = substr($clean, 0, 1024);
    }
    return $clean;
}

/**
 * @return array{lat:?float,lng:?float,heading:?float,pitch:?float,fov:?float,pano:?string}|null
 */
function guia_maps_360_parsear(string $url): ?array
{
    $url = trim($url);
    if ($url === '') {
        return null;
    }

    $lat = null;
    $lng = null;
    $heading = null;
    $pitch = null;
    $fov = null;
    $pano = null;

    if (preg_match('/@(-?\d+(?:\.\d+)?),(-?\d+(?:\.\d+)?)(?:,3a(?:,(\d+(?:\.\d+)?)y)?(?:,(\d+(?:\.\d+)?)h)?(?:,(\d+(?:\.\d+)?)t)?)?/i', $url, $m)) {
        $lat = (float) $m[1];
        $lng = (float) $m[2];
        if (isset($m[3]) && $m[3] !== '') {
            $fov = (float) $m[3];
        }
        if (isset($m[4]) && $m[4] !== '') {
            $heading = (float) $m[4];
        }
        if (isset($m[5]) && $m[5] !== '') {
            // En URLs de Maps, t≈90 mira al horizonte; Embed API usa pitch (−90…90) ≈ 90 − t.
            $pitch = 90.0 - (float) $m[5];
        }
    }

    if (preg_match('/[?&]cbll=(-?\d+(?:\.\d+)?),(-?\d+(?:\.\d+)?)/i', $url, $m)) {
        $lat = (float) $m[1];
        $lng = (float) $m[2];
    }

    if (preg_match('/!1s(AF1Qip[A-Za-z0-9_-]+|[A-Za-z0-9_-]{10,})/i', $url, $m)) {
        $pano = $m[1];
    }
    if (preg_match('/[?&]pano=([^&]+)/i', $url, $m)) {
        $pano = rawurldecode($m[1]);
    }

    if (preg_match('/[?&]cbp=([^&]+)/i', $url, $m)) {
        $parts = explode(',', rawurldecode($m[1]));
        if (isset($parts[1]) && is_numeric($parts[1])) {
            $heading = (float) $parts[1];
        }
        if (isset($parts[4]) && is_numeric($parts[4])) {
            $pitch = (float) $parts[4];
        }
    }

    if ($lat === null && $lng === null && $pano === null) {
        return null;
    }

    return [
        'lat' => $lat,
        'lng' => $lng,
        'heading' => $heading,
        'pitch' => $pitch,
        'fov' => $fov,
        'pano' => $pano,
    ];
}

/**
 * URL lista para iframe (Embed API Street View o /maps/embed).
 * Los IDs AF1Qip… son foto-esferas de Google (no panoides clásicos): Embed API v1
 * los rechaza con «Invalid pano»; se embeben con el formato pb= tradicional.
 */
function guia_maps_360_embed_url(?string $url, ?string $apiKey = null): ?string
{
    $url = trim((string) $url);
    if ($url === '') {
        return null;
    }

    if (preg_match('#https?://(?:www\.)?google\.[^/]+/maps/embed(?:/v1/[\w-]+)?\?#i', $url)
        || preg_match('#https?://(?:www\.)?google\.[^/]+/maps/embed\?#i', $url)
        || str_contains($url, '/maps/embed?')
        || str_contains($url, '/maps/embed/')) {
        return $url;
    }
    if (stripos($url, 'output=svembed') !== false) {
        return $url;
    }

    $parsed = guia_maps_360_parsear($url);
    if ($parsed === null) {
        return null;
    }

    if (function_exists('google_maps_api_key')) {
        // ya cargado
    } elseif (is_file(__DIR__ . '/maps_helper.php')) {
        require_once __DIR__ . '/maps_helper.php';
    }
    $apiKey = $apiKey !== null ? trim($apiKey) : '';
    if ($apiKey === '' && function_exists('google_maps_api_key')) {
        $apiKey = google_maps_api_key();
    }

    $heading = (float) ($parsed['heading'] ?? 0.0);
    $pitch = max(-90.0, min(90.0, (float) ($parsed['pitch'] ?? 0.0)));
    $fov = (float) ($parsed['fov'] ?? 80.0);
    $fov = max(10.0, min(100.0, $fov));
    $pano = isset($parsed['pano']) ? trim((string) $parsed['pano']) : '';
    $esFotoEsfera = $pano !== '' && (bool) preg_match('/^AF1Qip/i', $pano);
    $lat = $parsed['lat'];
    $lng = $parsed['lng'];

    // Foto-esfera (contribución 360° en Maps): embed con pb= (sin Embed API v1).
    if ($esFotoEsfera && $lat !== null && $lng !== null) {
        $fovFactor = round(max(0.1, min(1.0, $fov / 100.0)), 3);
        $pb = sprintf(
            '!1m0!3m2!1ses-419!2spe!6m8!1m7!1s%s!2m2!1d%s!2d%s!3f%s!4f%s!5f%s',
            $pano,
            rtrim(rtrim(sprintf('%.8F', $lat), '0'), '.'),
            rtrim(rtrim(sprintf('%.8F', $lng), '0'), '.'),
            rtrim(rtrim(sprintf('%.2F', $heading), '0'), '.'),
            rtrim(rtrim(sprintf('%.2F', $pitch), '0'), '.'),
            rtrim(rtrim(sprintf('%.3F', $fovFactor), '0'), '.')
        );
        return 'https://www.google.com/maps/embed?pb=' . rawurlencode($pb);
    }

    if ($apiKey !== '') {
        $params = [
            'key' => $apiKey,
            'heading' => round($heading, 2),
            'pitch' => round($pitch, 2),
            'fov' => round($fov, 2),
        ];
        // Solo panoides clásicos de Street View (nunca AF1Qip…).
        if ($pano !== '' && !$esFotoEsfera) {
            $params['pano'] = $pano;
        } elseif ($lat !== null && $lng !== null) {
            $params['location'] = $lat . ',' . $lng;
        } else {
            return null;
        }
        return 'https://www.google.com/maps/embed/v1/streetview?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    }

    if ($lat === null || $lng === null) {
        return null;
    }
    $cbp = '0,' . round($heading, 2) . ',,0,' . round($pitch, 2);
    return 'https://www.google.com/maps?layer=c&cbll='
        . rawurlencode($lat . ',' . $lng)
        . '&cbp=' . rawurlencode($cbp)
        . '&output=svembed';
}

function guia_eliminar_imagen(?string $path): void
{
    $path = trim(str_replace('\\', '/', (string) $path), '/');
    if ($path === '' || !preg_match('#^img/guia_turistica/[A-Za-z0-9._/-]+\.webp$#', $path)) {
        return;
    }
    $full = realpath(__DIR__ . '/../' . str_replace('/', DIRECTORY_SEPARATOR, $path));
    $baseMain = realpath(__DIR__ . '/../' . guia_imagen_dir());
    $baseGal = realpath(__DIR__ . '/../' . guia_galeria_dir());
    if ($full === false) {
        return;
    }
    if (($baseMain && str_starts_with($full, $baseMain)) || ($baseGal && str_starts_with($full, $baseGal))) {
        if (is_file($full)) {
            @unlink($full);
        }
    }
}

function guia_punto_galeria_listar(PDO $pdo, int $idPunto, bool $soloActivos = true): array
{
    $sql = 'SELECT id_galeria, url_imagen, orden FROM guia_punto_galeria WHERE id_punto = ?';
    if ($soloActivos) {
        $sql .= " AND estado = 'activo'";
    }
    $sql .= ' ORDER BY orden ASC, id_galeria ASC';
    $st = $pdo->prepare($sql);
    $st->execute([$idPunto]);
    $rows = $st->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as &$row) {
        $row['url'] = guia_imagen_url((string) ($row['url_imagen'] ?? ''));
    }
    unset($row);
    return $rows;
}

/**
 * @return list<array<string, mixed>>
 */
function guia_punto_video_listar(PDO $pdo, int $idPunto, bool $soloActivos = true): array
{
    if ($idPunto <= 0) {
        return [];
    }
    $sql = 'SELECT id_video, id_punto, url_youtube, orden, estado FROM guia_punto_video WHERE id_punto = ?';
    if ($soloActivos) {
        $sql .= " AND estado = 'activo'";
    }
    $sql .= ' ORDER BY orden ASC, id_video ASC';
    $st = $pdo->prepare($sql);
    $st->execute([$idPunto]);
    $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    foreach ($rows as &$row) {
        $row = guia_punto_video_formatear_fila($row);
    }
    unset($row);

    return $rows;
}

/**
 * @param array<string, mixed> $row
 * @return array<string, mixed>
 */
function guia_punto_video_formatear_fila(array $row): array
{
    $url = guia_youtube_normalizar((string) ($row['url_youtube'] ?? ''));
    $embed = $url !== null ? guia_youtube_embed_url($url) : null;
    $videoId = $url !== null ? guia_youtube_extraer_id($url) : null;

    return [
        'id_video' => (int) ($row['id_video'] ?? 0),
        'id_punto' => (int) ($row['id_punto'] ?? 0),
        'url_youtube' => $url,
        'youtube_embed' => $embed,
        'youtube_id' => $videoId,
        'thumb_url' => $videoId !== null ? 'https://img.youtube.com/vi/' . $videoId . '/hqdefault.jpg' : null,
        'orden' => (int) ($row['orden'] ?? 0),
        'estado' => (string) ($row['estado'] ?? 'activo'),
    ];
}

/** Mantiene guia_punto.url_youtube alineado al primer video activo (compat. admin). */
function guia_punto_sync_youtube_legacy(PDO $pdo, int $idPunto): void
{
    if ($idPunto <= 0) {
        return;
    }
    $st = $pdo->prepare(
        "SELECT url_youtube FROM guia_punto_video
         WHERE id_punto = ? AND estado = 'activo'
         ORDER BY orden ASC, id_video ASC LIMIT 1"
    );
    $st->execute([$idPunto]);
    $url = $st->fetchColumn();
    $url = is_string($url) && trim($url) !== '' ? guia_youtube_normalizar($url) : null;
    $pdo->prepare('UPDATE guia_punto SET url_youtube = ? WHERE id_punto = ?')
        ->execute([$url, $idPunto]);
}

/**
 * @return list<array<string,mixed>>
 */
function guia_punto_videos_legacy_desde_fila(array $row): array
{
    $raw = trim((string) ($row['url_youtube'] ?? ''));
    if ($raw === '') {
        return [];
    }
    $legacy = guia_punto_video_formatear_fila([
        'id_video' => 0,
        'id_punto' => (int) ($row['id_punto'] ?? 0),
        'url_youtube' => $raw,
        'orden' => 1,
        'estado' => 'activo',
    ]);

    return !empty($legacy['youtube_embed']) ? [$legacy] : [];
}

/**
 * Si solo existe url_youtube legacy, crea el primer registro en guia_punto_video.
 */
function guia_punto_video_asegurar_legacy_en_tabla(PDO $pdo, int $idPunto): void
{
    if ($idPunto <= 0) {
        return;
    }
    try {
        $st = $pdo->prepare('SELECT COUNT(*) FROM guia_punto_video WHERE id_punto = ?');
        $st->execute([$idPunto]);
        if ((int) $st->fetchColumn() > 0) {
            return;
        }
        $stUrl = $pdo->prepare('SELECT url_youtube FROM guia_punto WHERE id_punto = ? LIMIT 1');
        $stUrl->execute([$idPunto]);
        $raw = trim((string) ($stUrl->fetchColumn() ?: ''));
        if ($raw === '') {
            return;
        }
        $url = guia_youtube_normalizar($raw);
        if ($url === null) {
            return;
        }
        $pdo->prepare(
            'INSERT INTO guia_punto_video (id_punto, url_youtube, orden, estado) VALUES (?,?,?,?)'
        )->execute([$idPunto, $url, 1, 'activo']);
    } catch (Throwable $e) {
        // Tabla inexistente: la ficha sigue usando fallback legacy en formatear.
    }
}

/**
 * Videos activos para la ficha pública (tabla + legacy + auto-migración puntual).
 *
 * @return list<array<string,mixed>>
 */
function guia_punto_videos_para_ficha(PDO $pdo, int $idPunto, array $rowPunto): array
{
    guia_punto_video_asegurar_legacy_en_tabla($pdo, $idPunto);
    try {
        $videos = guia_punto_video_listar($pdo, $idPunto, true);
    } catch (Throwable $e) {
        $videos = [];
    }
    if ($videos !== []) {
        return $videos;
    }

    return guia_punto_videos_legacy_desde_fila($rowPunto);
}

/**
 * Listado para admin/cuenta (incluye legacy si la tabla está vacía).
 *
 * @return list<array<string,mixed>>
 */
function guia_punto_videos_admin_listar(PDO $pdo, int $idPunto, array $rowPunto, bool $soloActivos = false): array
{
    try {
        $videos = guia_punto_video_listar($pdo, $idPunto, $soloActivos);
    } catch (Throwable $e) {
        $videos = [];
    }
    if ($videos !== []) {
        return $videos;
    }

    return guia_punto_videos_legacy_desde_fila($rowPunto);
}

/**
 * @return array<string,mixed>
 */
function guia_punto_video_agregar(PDO $pdo, int $idPunto, string $urlRaw): array
{
    if ($idPunto <= 0) {
        throw new RuntimeException('Punto no válido');
    }
    guia_punto_video_asegurar_legacy_en_tabla($pdo, $idPunto);
    $url = guia_youtube_normalizar($urlRaw);
    if ($url === null) {
        throw new RuntimeException('El enlace de YouTube no es válido');
    }
    $stOrd = $pdo->prepare('SELECT COALESCE(MAX(orden), 0) FROM guia_punto_video WHERE id_punto = ?');
    $stOrd->execute([$idPunto]);
    $orden = (int) $stOrd->fetchColumn() + 1;
    $pdo->prepare(
        'INSERT INTO guia_punto_video (id_punto, url_youtube, orden, estado) VALUES (?,?,?,?)'
    )->execute([$idPunto, $url, $orden, 'activo']);
    $idVideo = (int) $pdo->lastInsertId();
    guia_punto_sync_youtube_legacy($pdo, $idPunto);
    guia_punto_touch_actualizacion($pdo, $idPunto);

    return guia_punto_video_formatear_fila([
        'id_video' => $idVideo,
        'id_punto' => $idPunto,
        'url_youtube' => $url,
        'orden' => $orden,
        'estado' => 'activo',
    ]);
}

function guia_punto_video_eliminar(PDO $pdo, int $idPunto, int $idVideo): void
{
    if ($idPunto <= 0) {
        throw new RuntimeException('Datos de video inválidos');
    }
    if ($idVideo <= 0) {
        $pdo->prepare('UPDATE guia_punto SET url_youtube = NULL WHERE id_punto = ?')->execute([$idPunto]);
        guia_punto_touch_actualizacion($pdo, $idPunto);

        return;
    }
    $pdo->prepare('DELETE FROM guia_punto_video WHERE id_video = ? AND id_punto = ?')
        ->execute([$idVideo, $idPunto]);
    guia_punto_sync_youtube_legacy($pdo, $idPunto);
    guia_punto_touch_actualizacion($pdo, $idPunto);
}

/**
 * @return list<array<string,mixed>>
 */
function guia_puntos_por_usuario(PDO $pdo, int $idUsuario, bool $soloActivos = false): array
{
    if ($idUsuario <= 0) {
        return [];
    }
    $sql = 'SELECT id_punto, nombre, slug, tipo, estado, url_imagen, orden, visitas
            FROM guia_punto WHERE id_usuario = ?';
    if ($soloActivos) {
        $sql .= " AND estado = 'activo'";
    }
    $sql .= ' ORDER BY orden ASC, nombre ASC';
    $st = $pdo->prepare($sql);
    $st->execute([$idUsuario]);
    $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    foreach ($rows as &$row) {
        $row['url_imagen_publica'] = guia_imagen_url($row['url_imagen'] ?? null);
        $row['tipo_label'] = guia_tipo_label((string) ($row['tipo'] ?? 'turismo'));
        $row['url'] = guia_punto_public_url((string) ($row['slug'] ?? ''));
        $row['visitas_texto'] = guia_format_visitas_label((int) ($row['visitas'] ?? 0));
    }
    unset($row);
    return $rows;
}

function guia_punto_por_usuario_e_id(PDO $pdo, int $idUsuario, int $idPunto): ?array
{
    if ($idUsuario <= 0 || $idPunto <= 0) {
        return null;
    }
    $st = $pdo->prepare('SELECT * FROM guia_punto WHERE id_punto = ? AND id_usuario = ? LIMIT 1');
    $st->execute([$idPunto, $idUsuario]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function guia_usuario_puede_gestionar(PDO $pdo, int $idUsuario, int $idPunto): bool
{
    $row = guia_punto_por_usuario_e_id($pdo, $idUsuario, $idPunto);
    return $row !== null && (string) ($row['estado'] ?? '') === 'activo';
}

function guia_codigo_asociacion_normalizar(string $codigo): string
{
    return strtoupper(preg_replace('/[^A-Z0-9]/', '', $codigo) ?? '');
}

function guia_codigo_asociacion_generar(PDO $pdo): string
{
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $len = strlen($chars);

    for ($attempt = 0; $attempt < 60; $attempt++) {
        $code = '';
        for ($i = 0; $i < 8; $i++) {
            $code .= $chars[random_int(0, $len - 1)];
        }
        $st = $pdo->prepare(
            'SELECT 1 FROM guia_punto WHERE codigo_asociacion = ? LIMIT 1'
        );
        $st->execute([$code]);
        if (!$st->fetchColumn()) {
            return $code;
        }
    }

    throw new RuntimeException('No se pudo generar un código de asociación único.');
}

function guia_punto_asegurar_codigo_asociacion(PDO $pdo, int $idPunto): string
{
    if ($idPunto <= 0) {
        throw new InvalidArgumentException('Punto inválido.');
    }
    $st = $pdo->prepare(
        'SELECT codigo_asociacion FROM guia_punto WHERE id_punto = ? LIMIT 1'
    );
    $st->execute([$idPunto]);
    $actual = guia_codigo_asociacion_normalizar((string) ($st->fetchColumn() ?: ''));
    if ($actual !== '') {
        return $actual;
    }
    $nuevo = guia_codigo_asociacion_generar($pdo);
    $pdo->prepare('UPDATE guia_punto SET codigo_asociacion = ? WHERE id_punto = ?')
        ->execute([$nuevo, $idPunto]);
    return $nuevo;
}

/**
 * @return array{ok: bool, msg: string, id_punto?: int, nombre?: string, slug?: string}
 */
function guia_punto_asociar_usuario_por_codigo(
    PDO $pdo,
    int $idPunto,
    int $idUsuario,
    string $codigo
): array {
    $codigo = guia_codigo_asociacion_normalizar($codigo);
    if ($idPunto <= 0) {
        return ['ok' => false, 'msg' => 'Punto inválido.'];
    }
    if ($idUsuario <= 0) {
        return ['ok' => false, 'msg' => 'Debes iniciar sesión para asociar el perfil.'];
    }
    if ($codigo === '' || strlen($codigo) < 6) {
        return ['ok' => false, 'msg' => 'Ingresa un código de asociación válido.'];
    }
    if (strlen($codigo) > 16) {
        return ['ok' => false, 'msg' => 'El código de asociación no es válido.'];
    }

    $stUsu = $pdo->prepare(
        "SELECT id_usuario, nombres, apellidos, email, estado, email_verificado
         FROM usuario WHERE id_usuario = ? LIMIT 1"
    );
    $stUsu->execute([$idUsuario]);
    $usuario = $stUsu->fetch(PDO::FETCH_ASSOC);
    if (!$usuario || (string) ($usuario['estado'] ?? '') !== 'activo') {
        return ['ok' => false, 'msg' => 'Tu cuenta no está activa.'];
    }

    $stPunto = $pdo->prepare(
        'SELECT id_punto, nombre, slug, estado, id_usuario, codigo_asociacion
         FROM guia_punto WHERE id_punto = ? LIMIT 1'
    );
    $stPunto->execute([$idPunto]);
    $punto = $stPunto->fetch(PDO::FETCH_ASSOC);
    if (!$punto) {
        return ['ok' => false, 'msg' => 'Punto turístico no encontrado.'];
    }
    if ((string) ($punto['estado'] ?? '') !== 'activo') {
        return ['ok' => false, 'msg' => 'Este punto no está disponible para asociación.'];
    }
    if ((int) ($punto['id_usuario'] ?? 0) > 0) {
        if ((int) $punto['id_usuario'] === $idUsuario) {
            return [
                'ok' => true,
                'msg' => 'Ya gestionas este punto turístico.',
                'asociado_nuevo' => false,
                'id_punto' => (int) $punto['id_punto'],
                'nombre' => (string) ($punto['nombre'] ?? ''),
                'slug' => (string) ($punto['slug'] ?? ''),
            ];
        }
        return ['ok' => false, 'msg' => 'Este punto ya tiene un gestor asignado.'];
    }

    $codigoPunto = guia_codigo_asociacion_normalizar((string) ($punto['codigo_asociacion'] ?? ''));
    if ($codigoPunto === '' || !hash_equals($codigoPunto, $codigo)) {
        return ['ok' => false, 'msg' => 'El código ingresado no es correcto.'];
    }

    $stUpd = $pdo->prepare(
        'UPDATE guia_punto SET id_usuario = ?, fecha_actualizacion = NOW()
         WHERE id_punto = ? AND id_usuario IS NULL'
    );
    $stUpd->execute([$idUsuario, $idPunto]);
    if ($stUpd->rowCount() === 0) {
        return ['ok' => false, 'msg' => 'No se pudo completar la asociación. Intenta de nuevo.'];
    }

    if (!function_exists('cache_invalidate_guia_listar')) {
        require_once __DIR__ . '/cache_helper.php';
    }
    cache_invalidate_guia_listar();

    return [
        'ok' => true,
        'msg' => 'Perfil asociado correctamente. Ya puedes gestionarlo desde tu cuenta.',
        'asociado_nuevo' => true,
        'id_punto' => (int) $punto['id_punto'],
        'nombre' => (string) ($punto['nombre'] ?? ''),
        'slug' => (string) ($punto['slug'] ?? ''),
        'usuario' => $usuario,
    ];
}

function guia_punto_gestor_activo(PDO $pdo, int $idPunto): ?array
{
    if ($idPunto <= 0) {
        return null;
    }
    $st = $pdo->prepare(
        "SELECT id_punto, nombre, slug, url_imagen, estado, id_usuario
         FROM guia_punto
         WHERE id_punto = ? AND estado = 'activo'
         LIMIT 1"
    );
    $st->execute([$idPunto]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function guia_procesar_archivo(array $file, string $prefix, string $relDir): string
{
    require_once __DIR__ . '/image_upload_helper.php';
    $res = image_upload_procesar($file, $relDir, $prefix, 1366, 5 * 1024 * 1024);
    if (empty($res['ok']) || empty($res['db_url'])) {
        throw new RuntimeException((string) ($res['msg'] ?? 'No se pudo procesar la imagen'));
    }
    return (string) $res['db_url'];
}

function guia_format_visitas_label(int $visitas): string
{
    return $visitas . ' visita' . ($visitas === 1 ? '' : 's');
}

function guia_format_visitas_hero_label(int $visitas): string
{
    return 'Visitado : ' . $visitas . ($visitas === 1 ? ' vez' : ' veces');
}

function guia_punto_touch_actualizacion(PDO $pdo, int $idPunto): void
{
    if ($idPunto <= 0) {
        return;
    }
    $pdo->prepare('UPDATE guia_punto SET fecha_actualizacion = NOW() WHERE id_punto = ?')
        ->execute([$idPunto]);
    if (!function_exists('cache_invalidate_guia_listar')) {
        require_once __DIR__ . '/cache_helper.php';
    }
    cache_invalidate_guia_listar();
}

function guia_punto_formatear(array $row, ?array $galeria = null, ?array $videos = null): array
{
    $slug = (string) ($row['slug'] ?? '');
    $galeria = $galeria ?? [];
    $imgs = [];
    $principal = guia_imagen_url($row['url_imagen'] ?? null);
    if ($principal !== '/img/imagen-no-disponible.webp') {
        $imgs[] = $principal;
    }
    foreach ($galeria as $g) {
        $u = guia_imagen_url((string) ($g['url_imagen'] ?? ''));
        if (!in_array($u, $imgs, true)) {
            $imgs[] = $u;
        }
    }
    if ($imgs === []) {
        $imgs[] = $principal;
    }

    if ($videos === null) {
        $rawYoutube = trim((string) ($row['url_youtube'] ?? ''));
        $videos = [];
        if ($rawYoutube !== '') {
            $videos[] = guia_punto_video_formatear_fila(['url_youtube' => $rawYoutube, 'id_video' => 0, 'id_punto' => (int) ($row['id_punto'] ?? 0), 'orden' => 1, 'estado' => 'activo']);
        }
    } else {
        $videos = array_values(array_filter(array_map(static function (array $v): ?array {
            return guia_punto_video_formatear_fila($v);
        }, $videos), static fn(?array $v): bool => $v !== null && !empty($v['youtube_embed'])));
        if ($videos === []) {
            $videos = guia_punto_videos_legacy_desde_fila($row);
        }
    }

    $firstVideo = $videos[0] ?? null;
    $urlYoutube = $firstVideo['url_youtube'] ?? null;
    $youtubeEmbed = $firstVideo['youtube_embed'] ?? null;

    $urlMaps360 = trim((string) ($row['url_maps_360'] ?? ''));
    $urlMaps360 = $urlMaps360 !== '' ? $urlMaps360 : null;
    $maps360Embed = $urlMaps360 !== null ? guia_maps_360_embed_url($urlMaps360) : null;

    return [
        'id_punto' => (int) ($row['id_punto'] ?? 0),
        'nombre' => (string) ($row['nombre'] ?? ''),
        'slug' => $slug,
        'tipo' => (string) ($row['tipo'] ?? 'turismo'),
        'tipo_label' => guia_tipo_label((string) ($row['tipo'] ?? 'turismo')),
        'descripcion' => (string) ($row['descripcion'] ?? ''),
        'latitud' => $row['latitud'] ?? null,
        'longitud' => $row['longitud'] ?? null,
        'url_imagen' => $principal,
        'videos' => $videos,
        'url_youtube' => $urlYoutube,
        'youtube_embed' => $youtubeEmbed,
        'tiene_video' => $youtubeEmbed !== null,
        'url_maps_360' => $urlMaps360,
        'maps_360_embed' => $maps360Embed,
        'tiene_maps_360' => $maps360Embed !== null,
        'url' => guia_punto_public_url($slug),
        'galeria' => array_map(static fn(array $g): array => [
            'id_galeria' => (int) ($g['id_galeria'] ?? 0),
            'url' => guia_imagen_url((string) ($g['url_imagen'] ?? '')),
        ], $galeria),
        'imagenes' => $imgs,
        'fecha_actualizacion' => (string) ($row['fecha_actualizacion'] ?? ''),
        'fecha_actualizacion_texto' => portal_format_fecha_actualizacion($row['fecha_actualizacion'] ?? null, false),
        'visitas' => (int) ($row['visitas'] ?? 0),
        'visitas_texto' => guia_format_visitas_label((int) ($row['visitas'] ?? 0)),
    ];
}

/**
 * Columnas para listado de cards (evita SELECT *).
 */
function guia_punto_select_listado(): string
{
    return 'id_punto, nombre, slug, tipo, descripcion, latitud, longitud, url_imagen, url_youtube,
            visitas, fecha_registro, fecha_actualizacion, orden, estado';
}

/**
 * Columnas mínimas para marcadores del mapa.
 */
function guia_punto_select_mapa(): string
{
    return 'id_punto, nombre, slug, tipo, descripcion, latitud, longitud, url_imagen';
}

/**
 * Ítem liviano para mapa (DirMapPopup / home_guia_mapa).
 *
 * @param array<string, mixed> $row
 * @return array<string, mixed>
 */
function guia_punto_formatear_mapa(array $row): array
{
    $slug = (string) ($row['slug'] ?? '');
    $tipo = (string) ($row['tipo'] ?? 'turismo');
    $principal = guia_imagen_url($row['url_imagen'] ?? null);
    $lat = isset($row['latitud']) ? (float) $row['latitud'] : null;
    $lng = isset($row['longitud']) ? (float) $row['longitud'] : null;

    return [
        'id_punto' => (int) ($row['id_punto'] ?? 0),
        'nombre' => (string) ($row['nombre'] ?? ''),
        'slug' => $slug,
        'tipo' => $tipo,
        'tipo_label' => guia_tipo_label($tipo),
        'tipo_icono' => guia_tipo_icono($tipo),
        'descripcion' => (string) ($row['descripcion'] ?? ''),
        'latitud' => $lat,
        'longitud' => $lng,
        'url_imagen' => $principal,
        'url' => guia_punto_public_url($slug),
        'imagenes' => [$principal],
    ];
}
