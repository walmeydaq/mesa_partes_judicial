<?php
declare(strict_types=1);

require_once __DIR__ . '/image_upload_helper.php';

/**
 * @return array<string, array{label:string, icon:string, color:string}>
 */
function alerta_ciudadana_tipos_default(): array
{
    return [
        'punto_infeccioso' => [
            'label' => 'Punto infeccioso',
            'icon' => 'fa-biohazard',
            'color' => '#dc2626',
        ],
        'bloqueo_vias' => [
            'label' => 'Bloqueo de vías',
            'icon' => 'fa-road-barrier',
            'color' => '#ea580c',
        ],
        'calle_sin_luz' => [
            'label' => 'Calle sin luz',
            'icon' => 'fa-lightbulb',
            'color' => '#ca8a04',
        ],
        'huecos_pista' => [
            'label' => 'Huecos en pista',
            'icon' => 'fa-circle-exclamation',
            'color' => '#92400e',
        ],
        'postes_mal_estado' => [
            'label' => 'Postes en mal estado',
            'icon' => 'fa-bolt',
            'color' => '#64748b',
        ],
    ];
}

function alerta_ciudadana_tipos_reset_cache(): void
{
    $GLOBALS['__alerta_tipos_cache_version'] = (int) ($GLOBALS['__alerta_tipos_cache_version'] ?? 0) + 1;
}

function alerta_ciudadana_slugify(string $text): string
{
    $text = mb_strtolower(trim($text), 'UTF-8');
    $text = str_replace(
        ['á', 'é', 'í', 'ó', 'ú', 'ñ', 'ü'],
        ['a', 'e', 'i', 'o', 'u', 'n', 'u'],
        $text
    );
    $text = preg_replace('/[^a-z0-9\s_-]/', '', $text) ?? '';
    $text = preg_replace('/[\s-]+/', '_', $text) ?? '';
    return trim($text, '_') ?: 'tipo_alerta';
}

/** Slug para URL pública (guiones). */
function alerta_ciudadana_url_slugify(string $text): string
{
    $text = mb_strtolower(trim($text), 'UTF-8');
    $text = str_replace(
        ['á', 'é', 'í', 'ó', 'ú', 'ñ', 'ü'],
        ['a', 'e', 'i', 'o', 'u', 'n', 'u'],
        $text
    );
    $text = preg_replace('/[^a-z0-9\s_-]/', '', $text) ?? '';
    $text = preg_replace('/[\s_]+/', '-', $text) ?? '';
    $text = preg_replace('/-+/', '-', $text) ?? '';
    return trim($text, '-') ?: 'alerta';
}

/**
 * Genera un slug único basado en tipo + descripción + id.
 */
function alerta_ciudadana_generar_slug(string $tipo, string $descripcion, int $idAlerta): string
{
    $idAlerta = max(1, $idAlerta);
    $tipoPart = alerta_ciudadana_url_slugify(str_replace('_', '-', $tipo));
    $descPart = alerta_ciudadana_url_slugify(mb_substr(trim($descripcion), 0, 80, 'UTF-8'));
    $base = trim($tipoPart . ($descPart !== '' && $descPart !== 'alerta' ? '-' . $descPart : ''), '-');
    $base = mb_substr($base, 0, 100, 'UTF-8');
    $base = rtrim($base, '-') ?: 'alerta';

    return $base . '-' . $idAlerta;
}

/**
 * Asigna (o regenera) slug en BD. Devuelve el slug guardado.
 */
function alerta_ciudadana_asignar_slug(PDO $pdo, int $idAlerta, string $tipo, string $descripcion): string
{
    $idAlerta = max(1, $idAlerta);
    $slug = alerta_ciudadana_generar_slug($tipo, $descripcion, $idAlerta);

    $stCheck = $pdo->prepare(
        'SELECT id_alerta FROM alerta_ciudadana WHERE slug = ? AND id_alerta <> ? LIMIT 1'
    );
    $stCheck->execute([$slug, $idAlerta]);
    if ($stCheck->fetchColumn()) {
        $slug = 'alerta-' . $idAlerta;
    }

    $st = $pdo->prepare('UPDATE alerta_ciudadana SET slug = ? WHERE id_alerta = ?');
    $st->execute([$slug, $idAlerta]);

    return $slug;
}

function alerta_ciudadana_normalizar_icono(?string $raw): string
{
    $icon = trim((string) $raw);
    $icon = preg_replace('/^(fa[srlbd]?|fa-solid|fa-regular|fa-brands|fa-light|fa-thin)\s+/i', '', $icon) ?? $icon;
    if (!preg_match('/^fa-[a-z0-9-]+$/', $icon)) {
        return 'fa-triangle-exclamation';
    }

    return $icon;
}

function alerta_ciudadana_normalizar_color(?string $raw): string
{
    $color = trim((string) $raw);
    if (preg_match('/^#[0-9a-fA-F]{6}$/', $color)) {
        return strtolower($color);
    }

    return '#6b7280';
}

function alerta_ciudadana_tipos_tabla_existe(PDO $pdo): bool
{
    static $exists = null;
    if ($exists !== null) {
        return $exists;
    }
    try {
        $st = $pdo->query("SHOW TABLES LIKE 'alerta_ciudadana_tipo'");
        $exists = (bool) ($st && $st->fetchColumn());
    } catch (Throwable $e) {
        $exists = false;
    }

    return $exists;
}

function alerta_ciudadana_tipos_seed(PDO $pdo): void
{
    if (!alerta_ciudadana_tipos_tabla_existe($pdo)) {
        return;
    }

    $count = (int) $pdo->query('SELECT COUNT(*) FROM alerta_ciudadana_tipo')->fetchColumn();
    if ($count > 0) {
        return;
    }

    $orden = 1;
    $stmt = $pdo->prepare(
        'INSERT INTO alerta_ciudadana_tipo (slug, label, icon, color, orden, estado)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    foreach (alerta_ciudadana_tipos_default() as $slug => $meta) {
        $stmt->execute([
            $slug,
            $meta['label'],
            $meta['icon'],
            $meta['color'],
            $orden++,
            'activo',
        ]);
    }
}

/** Inserta tipos del catálogo que aún no existen (idempotente por slug). */
function alerta_ciudadana_tipos_ensure_defaults(PDO $pdo): void
{
    if (!alerta_ciudadana_tipos_tabla_existe($pdo)) {
        return;
    }

    $chk = $pdo->prepare('SELECT id_tipo FROM alerta_ciudadana_tipo WHERE slug = ? LIMIT 1');
    $ins = $pdo->prepare(
        'INSERT INTO alerta_ciudadana_tipo (slug, label, icon, color, orden, estado)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $orden = (int) $pdo->query('SELECT COALESCE(MAX(orden), 0) FROM alerta_ciudadana_tipo')->fetchColumn();
    $added = false;
    foreach (alerta_ciudadana_tipos_default() as $slug => $meta) {
        $chk->execute([$slug]);
        if ($chk->fetchColumn()) {
            continue;
        }
        $orden++;
        $ins->execute([
            $slug,
            $meta['label'],
            $meta['icon'],
            $meta['color'],
            $orden,
            'activo',
        ]);
        $added = true;
    }
    if ($added) {
        alerta_ciudadana_tipos_reset_cache();
    }
}

/**
 * @return array<string, array{label:string, icon:string, color:string}>
 */
function alerta_ciudadana_tipos(?PDO $pdo = null, bool $soloActivos = true): array
{
    static $cache = [];

    if ($pdo === null && isset($GLOBALS['pdo']) && $GLOBALS['pdo'] instanceof PDO) {
        $pdo = $GLOBALS['pdo'];
    }

    $version = (int) ($GLOBALS['__alerta_tipos_cache_version'] ?? 0);
    $cacheKey = $version . ':' . ($soloActivos ? 'activo' : 'todos');
    if (isset($cache[$cacheKey])) {
        return $cache[$cacheKey];
    }

    if ($pdo instanceof PDO && alerta_ciudadana_tipos_tabla_existe($pdo)) {
        $sql = 'SELECT slug, label, icon, color FROM alerta_ciudadana_tipo';
        if ($soloActivos) {
            $sql .= " WHERE estado = 'activo'";
        }
        $sql .= ' ORDER BY orden ASC, id_tipo ASC';
        $rows = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC) ?: [];
        if ($rows !== []) {
            $out = [];
            foreach ($rows as $row) {
                $slug = (string) ($row['slug'] ?? '');
                if ($slug === '') {
                    continue;
                }
                $out[$slug] = [
                    'label' => (string) ($row['label'] ?? $slug),
                    'icon' => alerta_ciudadana_normalizar_icono($row['icon'] ?? null),
                    'color' => alerta_ciudadana_normalizar_color($row['color'] ?? null),
                ];
            }
            $cache[$cacheKey] = $out;
            return $out;
        }
    }

    $defaults = alerta_ciudadana_tipos_default();
    $cache[$cacheKey] = $soloActivos ? $defaults : $defaults;
    return $cache[$cacheKey];
}

function alerta_ciudadana_tipo_es_valido(string $tipo, ?PDO $pdo = null): bool
{
    return array_key_exists($tipo, alerta_ciudadana_tipos($pdo, true));
}

function alerta_ciudadana_tipo_label(string $tipo, ?PDO $pdo = null): string
{
    $tipos = alerta_ciudadana_tipos($pdo, false);
    return $tipos[$tipo]['label'] ?? $tipo;
}

function alerta_ciudadana_parse_coord($value): ?float
{
    if ($value === null || $value === '') {
        return null;
    }
    if (!is_numeric($value)) {
        return null;
    }
    $f = (float) $value;
    return is_finite($f) ? $f : null;
}

function alerta_ciudadana_coords_validas(?float $lat, ?float $lng): bool
{
    if ($lat === null || $lng === null) {
        return false;
    }
    return $lat >= -90 && $lat <= 90 && $lng >= -180 && $lng <= 180 && ($lat !== 0.0 || $lng !== 0.0);
}

function alerta_ciudadana_imagen_path_valida(string $path): bool
{
    return (bool) preg_match('#^img/alertas_ciudadanas/[a-zA-Z0-9_\-\.]+\.webp$#', $path);
}

/**
 * @param array<string,mixed> $file
 * @return array{ok:bool,msg:string,db_url?:string}
 */
function alerta_ciudadana_subir_imagen(array $file): array
{
    return image_upload_procesar($file, 'img/alertas_ciudadanas', 'alerta_', 1366);
}

function alerta_ciudadana_dias_vigencia(PDO $pdo): int
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    try {
        $st = $pdo->query('SELECT alerta_ciudadana_dias_vigencia FROM configuracion LIMIT 1');
        $val = (int) ($st->fetchColumn() ?: 30);
        $cache = max(0, min(365, $val));
        return $cache;
    } catch (Throwable $e) {
        return 30;
    }
}

function alerta_ciudadana_calcular_vencimiento(PDO $pdo, string $fechaPublicacion): ?string
{
    $dias = alerta_ciudadana_dias_vigencia($pdo);
    if ($dias <= 0) {
        return null;
    }
    $ts = strtotime($fechaPublicacion);
    if ($ts === false) {
        return null;
    }
    return date('Y-m-d H:i:s', $ts + ($dias * 86400));
}

function alerta_ciudadana_cerrar_vencidas(PDO $pdo): int
{
    $st = $pdo->prepare(
        "UPDATE alerta_ciudadana
         SET estado = 'cerrado', fecha_cierre = NOW()
         WHERE estado = 'publicado'
           AND fecha_vencimiento IS NOT NULL
           AND fecha_vencimiento < NOW()"
    );
    $st->execute();
    return $st->rowCount();
}

function alerta_ciudadana_imagen_tabla_existe(PDO $pdo): bool
{
    static $exists = null;
    if ($exists !== null) {
        return $exists;
    }
    try {
        $st = $pdo->query("SHOW TABLES LIKE 'alerta_ciudadana_imagen'");
        $exists = (bool) ($st && $st->fetchColumn());
    } catch (Throwable $e) {
        $exists = false;
    }

    return $exists;
}

function alerta_ciudadana_imagen_url_publica(?string $path): string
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

/**
 * @param list<int> $idsAlerta
 * @return array<int, list<string>>
 */
function alerta_ciudadana_imagenes_por_alertas(PDO $pdo, array $idsAlerta): array
{
    $idsAlerta = array_values(array_unique(array_filter(array_map('intval', $idsAlerta), static fn(int $id): bool => $id > 0)));
    if ($idsAlerta === [] || !alerta_ciudadana_imagen_tabla_existe($pdo)) {
        return [];
    }

    $placeholders = implode(',', array_fill(0, count($idsAlerta), '?'));
    $st = $pdo->prepare(
        "SELECT id_alerta, url_imagen
         FROM alerta_ciudadana_imagen
         WHERE id_alerta IN ($placeholders) AND estado = 'activo'
         ORDER BY orden ASC, id_imagen ASC"
    );
    $st->execute($idsAlerta);

    $out = [];
    while ($row = $st->fetch(PDO::FETCH_ASSOC)) {
        $id = (int) ($row['id_alerta'] ?? 0);
        if ($id <= 0) {
            continue;
        }
        $out[$id][] = alerta_ciudadana_imagen_url_publica((string) ($row['url_imagen'] ?? ''));
    }

    return $out;
}

/**
 * @return list<array{name:string,type:string,tmp_name:string,error:int,size:int}>
 */
function alerta_ciudadana_files_desde_request(string $field = 'foto_imagen'): array
{
    if (empty($_FILES[$field])) {
        return [];
    }

    $files = $_FILES[$field];
    if (!is_array($files['name'] ?? null)) {
        if (($files['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return [];
        }

        return [[
            'name' => (string) ($files['name'] ?? ''),
            'type' => (string) ($files['type'] ?? ''),
            'tmp_name' => (string) ($files['tmp_name'] ?? ''),
            'error' => (int) ($files['error'] ?? UPLOAD_ERR_NO_FILE),
            'size' => (int) ($files['size'] ?? 0),
        ]];
    }

    $out = [];
    foreach ($files['name'] as $i => $name) {
        $error = (int) ($files['error'][$i] ?? UPLOAD_ERR_NO_FILE);
        if ($error === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        $out[] = [
            'name' => (string) $name,
            'type' => (string) ($files['type'][$i] ?? ''),
            'tmp_name' => (string) ($files['tmp_name'][$i] ?? ''),
            'error' => $error,
            'size' => (int) ($files['size'][$i] ?? 0),
        ];
    }

    return $out;
}

function alerta_ciudadana_guardar_imagenes(PDO $pdo, int $idAlerta, array $urlsDb): void
{
    if ($idAlerta <= 0 || $urlsDb === [] || !alerta_ciudadana_imagen_tabla_existe($pdo)) {
        return;
    }

    $st = $pdo->prepare(
        "INSERT INTO alerta_ciudadana_imagen (id_alerta, url_imagen, orden, estado)
         VALUES (?, ?, ?, 'activo')"
    );
    foreach (array_values($urlsDb) as $i => $url) {
        $url = trim((string) $url);
        if ($url === '' || !alerta_ciudadana_imagen_path_valida($url)) {
            continue;
        }
        $st->execute([$idAlerta, $url, $i + 1]);
    }
}

function alerta_ciudadana_parse_anonimo(mixed $value): int
{
    if (is_bool($value)) {
        return $value ? 1 : 0;
    }
    $v = strtolower(trim((string) $value));
    return in_array($v, ['1', 'true', 'on', 'yes', 'si', 'sí'], true) ? 1 : 0;
}

/**
 * @param array<string,mixed> $row
 * @param list<string>|null $imagenesUrls
 * @return array<string,mixed>
 */
function alerta_ciudadana_fila_publica(array $row, ?array $imagenesUrls = null): array
{
    $tipo = (string) ($row['tipo'] ?? '');
    $meta = alerta_ciudadana_tipos(null, false)[$tipo] ?? ['label' => $tipo, 'icon' => 'fa-triangle-exclamation', 'color' => '#6b7280'];
    $img = trim((string) ($row['url_imagen'] ?? ''));
    $imgUrl = alerta_ciudadana_imagen_url_publica($img);
    if ($imagenesUrls === null) {
        $imagenesUrls = $img !== '' ? [$imgUrl] : [];
    }
    if ($imagenesUrls === []) {
        $imagenesUrls = [$imgUrl];
    }
    $fecha = (string) ($row['fecha_publicacion'] ?? $row['fecha_registro'] ?? '');
    $fechaFmt = $fecha !== '' ? date('d/m/Y H:i', strtotime($fecha)) : '';
    $esAnonimo = alerta_ciudadana_parse_anonimo($row['es_anonimo'] ?? 0) === 1;

    return [
        'id_alerta' => (int) ($row['id_alerta'] ?? 0),
        'slug' => (string) ($row['slug'] ?? ''),
        'tipo' => $tipo,
        'tipo_label' => $meta['label'],
        'tipo_icon' => $meta['icon'],
        'tipo_color' => $meta['color'],
        'descripcion' => (string) ($row['descripcion'] ?? ''),
        'latitud' => (float) ($row['latitud'] ?? 0),
        'longitud' => (float) ($row['longitud'] ?? 0),
        'direccion_referencia' => (string) ($row['direccion_referencia'] ?? ''),
        'url_imagen' => $imagenesUrls[0] ?? $imgUrl,
        'imagenes' => $imagenesUrls,
        'es_anonimo' => $esAnonimo,
        'autor_publico' => $esAnonimo ? 'Anónimo' : '',
        'estado' => (string) ($row['estado'] ?? ''),
        'visitas' => (int) ($row['visitas'] ?? 0),
        'fecha_publicacion' => $fecha,
        'fecha_publicacion_fmt' => $fechaFmt,
        'fecha_vencimiento' => (string) ($row['fecha_vencimiento'] ?? ''),
        'url' => alerta_ciudadana_public_url(
            (int) ($row['id_alerta'] ?? 0),
            null,
            (string) ($row['slug'] ?? '')
        ),
    ];
}

/**
 * @param array<string,mixed> $row
 * @param list<string>|null $imagenesUrls
 * @return array<string,mixed>
 */
function alerta_ciudadana_fila_cuenta(array $row, ?array $imagenesUrls = null): array
{
    $base = alerta_ciudadana_fila_publica($row, $imagenesUrls);
    $base['motivo_rechazo'] = (string) ($row['motivo_rechazo'] ?? '');
    $base['fecha_registro'] = (string) ($row['fecha_registro'] ?? '');
    $base['fecha_registro_fmt'] = $base['fecha_registro'] !== ''
        ? date('d/m/Y H:i', strtotime($base['fecha_registro']))
        : '';
    return $base;
}

function alerta_ciudadana_estado_label(string $estado): string
{
    $map = [
        'pendiente' => 'En revisión',
        'publicado' => 'Publicado',
        'rechazado' => 'Rechazado',
        'cerrado' => 'Cerrado',
    ];
    return $map[$estado] ?? $estado;
}

function alerta_ciudadana_invalidar_cache(): void
{
    if (!function_exists('cache_delete_prefix')) {
        require_once __DIR__ . '/cache_helper.php';
    }
    cache_delete_prefix('alerta_ciudadana_list_');
}

function alerta_ciudadana_public_url(int $idAlerta, ?string $baseUrl = null, ?string $slug = null): string
{
    $idAlerta = max(1, $idAlerta);
    $slug = trim((string) $slug);
    if ($slug !== '' && preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
        $path = '/alertas_ciudadanas/' . rawurlencode($slug);
    } else {
        $path = '/alertas_ciudadanas/' . $idAlerta;
    }
    if ($baseUrl !== null && $baseUrl !== '') {
        return rtrim($baseUrl, '/') . $path;
    }

    return $path;
}

/**
 * @return array<string,mixed>|null
 */
function alerta_ciudadana_por_id_publicado(PDO $pdo, int $idAlerta): ?array
{
    if ($idAlerta <= 0) {
        return null;
    }

    alerta_ciudadana_cerrar_vencidas($pdo);

    $st = $pdo->prepare(
        "SELECT *
         FROM alerta_ciudadana
         WHERE id_alerta = ? AND estado = 'publicado'
         LIMIT 1"
    );
    $st->execute([$idAlerta]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        return null;
    }

    $imagenesLote = alerta_ciudadana_imagenes_por_alertas($pdo, [$idAlerta]);
    $imagenesUrls = $imagenesLote[$idAlerta] ?? null;

    return alerta_ciudadana_fila_publica($row, $imagenesUrls);
}

/**
 * Busca alerta publicada por slug o por id numérico (string).
 *
 * @return array<string,mixed>|null
 */
function alerta_ciudadana_por_ref_publicado(PDO $pdo, string $ref): ?array
{
    $ref = trim($ref);
    if ($ref === '') {
        return null;
    }

    if (ctype_digit($ref)) {
        return alerta_ciudadana_por_id_publicado($pdo, (int) $ref);
    }

    if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $ref)) {
        return null;
    }

    alerta_ciudadana_cerrar_vencidas($pdo);

    $st = $pdo->prepare(
        "SELECT *
         FROM alerta_ciudadana
         WHERE slug = ? AND estado = 'publicado'
         LIMIT 1"
    );
    $st->execute([$ref]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        return null;
    }

    $idAlerta = (int) ($row['id_alerta'] ?? 0);
    $imagenesLote = alerta_ciudadana_imagenes_por_alertas($pdo, [$idAlerta]);
    $imagenesUrls = $imagenesLote[$idAlerta] ?? null;

    return alerta_ciudadana_fila_publica($row, $imagenesUrls);
}

function alerta_ciudadana_format_visitas_label(int $visitas): string
{
    require_once __DIR__ . '/directorio_horario_helper.php';

    return directorio_format_visitas_label($visitas);
}
