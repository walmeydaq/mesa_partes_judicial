<?php
declare(strict_types=1);

/**
 * Helpers PWA (manifest, iconos, splash, métricas).
 * Basado en Elonperu/core/pwa_helper.php adaptado a Directorio Chincha.
 */

function pwa_esta_activa(array $webConfig): bool
{
    return (int) ($webConfig['pwa_activo'] ?? 1) === 1;
}

function pwa_project_root(): string
{
    return dirname(__DIR__);
}

function pwa_theme_color(): string
{
    return '#B20F0F';
}

function pwa_background_color(): string
{
    return '#ffffff';
}

function pwa_short_name(string $title): string
{
    $title = trim($title);
    if ($title === '') {
        return 'Chincha';
    }
    if (mb_strlen($title, 'UTF-8') <= 14) {
        return $title;
    }
    return rtrim(mb_substr($title, 0, 14, 'UTF-8')) . '…';
}

/** @return list<string> */
function pwa_logo_candidates(array $webConfig): array
{
    $candidates = [];
    $logoRef = trim((string) ($webConfig['url_logo'] ?? ''));
    if ($logoRef !== '' && $logoRef !== '#') {
        $candidates[] = ltrim($logoRef, '/');
    }
    $candidates[] = 'img/logo.png';

    $theme = defined('THEME_NAME') ? THEME_NAME : 'chincha';
    $candidates[] = 'themes/' . $theme . '/favicon.ico';

    $favicon = trim((string) ($webConfig['url_favicon'] ?? ''));
    if ($favicon !== '') {
        $candidates[] = ltrim($favicon, '/');
    }

    return array_values(array_unique($candidates));
}

function pwa_resolve_logo_path(array $webConfig): ?string
{
    $root = pwa_project_root();
    foreach (pwa_logo_candidates($webConfig) as $relative) {
        $absolute = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
        if (is_file($absolute)) {
            return $absolute;
        }
    }
    return null;
}

function pwa_resolve_config_image_path(string $relative): ?string
{
    $relative = ltrim(str_replace('\\', '/', $relative), '/');
    if ($relative === '' || str_contains($relative, '..')) {
        return null;
    }
    $absolute = pwa_project_root() . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
    return is_file($absolute) ? $absolute : null;
}

function pwa_resolve_icon_path(array $webConfig): ?string
{
    $faviconRef = trim((string) ($webConfig['url_favicon'] ?? ''));
    $iconRef = trim((string) ($webConfig['url_pwa_icon'] ?? ''));
    $faviconPath = $faviconRef !== '' ? pwa_resolve_config_image_path($faviconRef) : null;
    $iconPath = $iconRef !== '' ? pwa_resolve_config_image_path($iconRef) : null;

    if ($faviconPath !== null && ($iconPath === null || filemtime($faviconPath) >= filemtime($iconPath))) {
        return $faviconPath;
    }
    if ($iconPath !== null) {
        return $iconPath;
    }

    return pwa_resolve_logo_path($webConfig);
}

function pwa_splash_public_url(array $webConfig): ?string
{
    $splashRef = trim((string) ($webConfig['url_pwa_splash'] ?? ''));
    if ($splashRef === '') {
        return null;
    }
    if (pwa_resolve_config_image_path($splashRef) === null) {
        return null;
    }
    return '/' . ltrim($splashRef, '/');
}

function pwa_splash_maskable_public_url(array $webConfig): ?string
{
    if (trim((string) ($webConfig['url_pwa_splash'] ?? '')) === '') {
        return null;
    }
    $path = 'img/pwa/splash-maskable.webp';
    if (pwa_resolve_config_image_path($path) !== null) {
        return '/' . $path;
    }
    return null;
}

/**
 * Asegura PNG estáticos listos para el manifest / escritorio Windows.
 * Devuelve rutas públicas con ?v=mtime para romper caché del SO.
 *
 * @return array{any_192: string, any_512: string, maskable_512: string}
 */
function pwa_ensure_static_icons(array $webConfig): array
{
    $root = pwa_project_root();
    $dir = $root . DIRECTORY_SEPARATOR . 'img' . DIRECTORY_SEPARATOR . 'pwa';
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }

    $source = pwa_resolve_icon_path($webConfig);
    $files = [
        'any_192' => ['name' => 'icon-192.png', 'size' => 192, 'maskable' => false],
        'any_512' => ['name' => 'icon-512.png', 'size' => 512, 'maskable' => false],
        'maskable_512' => ['name' => 'icon-512-maskable.png', 'size' => 512, 'maskable' => true],
    ];

    $out = [];
    foreach ($files as $key => $meta) {
        $absolute = $dir . DIRECTORY_SEPARATOR . $meta['name'];
        $needsBuild = !is_file($absolute);
        if (!$needsBuild && $source !== null && is_file($source)) {
            $needsBuild = filemtime($absolute) < filemtime($source);
        }
        if ($needsBuild && $source !== null) {
            $png = pwa_render_icon_png($source, $meta['size'], $meta['maskable']);
            if ($png !== null) {
                @file_put_contents($absolute, $png);
            }
        }
        $v = is_file($absolute) ? (int) filemtime($absolute) : time();
        $out[$key] = '/img/pwa/' . $meta['name'] . '?v=' . $v;
    }

    return $out;
}

/** @return list<array<string, string>> */
function pwa_build_manifest_icons(array $webConfig): array
{
    $icons = pwa_ensure_static_icons($webConfig);
    $list = [
        [
            'src' => $icons['any_192'],
            'sizes' => '192x192',
            'type' => 'image/png',
            'purpose' => 'any',
        ],
        [
            'src' => $icons['any_512'],
            'sizes' => '512x512',
            'type' => 'image/png',
            'purpose' => 'any',
        ],
        [
            'src' => $icons['maskable_512'],
            'sizes' => '512x512',
            'type' => 'image/png',
            'purpose' => 'maskable',
        ],
    ];

    if (!function_exists('favicon_resolve')) {
        require_once __DIR__ . '/favicon_helper.php';
    }
    $fav = favicon_resolve($webConfig);
    $favHref = (string) ($fav['href'] ?? '');
    $favPath = (string) (parse_url($favHref, PHP_URL_PATH) ?: '');
    if ($favHref !== '' && !str_ends_with($favPath, '/favicon.ico')) {
        array_unshift($list, [
            'src' => $favHref,
            'sizes' => '32x32',
            'type' => (string) ($fav['type'] ?? 'image/webp'),
            'purpose' => 'any',
        ]);
    }

    return $list;
}

function pwa_load_image(string $path)
{
    $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    return match ($ext) {
        'png' => @imagecreatefrompng($path),
        'jpg', 'jpeg' => @imagecreatefromjpeg($path),
        'webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false,
        'gif' => @imagecreatefromgif($path),
        default => false,
    };
}

/**
 * Genera PNG cuadrado del icono PWA.
 * Ancho del logo al 100%, márgenes transparentes, sin borde.
 * (maskable: mismo criterio; Android puede recortar esquinas).
 */
function pwa_render_icon_png(string $sourcePath, int $size, bool $maskable = false): ?string
{
    if (!extension_loaded('gd')) {
        return null;
    }

    $src = pwa_load_image($sourcePath);
    if ($src === false) {
        return null;
    }

    $srcW = imagesx($src);
    $srcH = imagesy($src);
    if ($srcW <= 0 || $srcH <= 0) {
        imagedestroy($src);
        return null;
    }

    $dst = imagecreatetruecolor($size, $size);
    if ($dst === false) {
        imagedestroy($src);
        return null;
    }

    imagealphablending($dst, false);
    imagesavealpha($dst, true);
    $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
    imagefilledrectangle($dst, 0, 0, $size, $size, $transparent);

    // Ancho al 100% (sin padding ni borde). Si el origen es más alto que ancho, caber por alto.
    $scale = $size / $srcW;
    $newW = $size;
    $newH = (int) max(1, round($srcH * $scale));
    if ($newH > $size) {
        $scale = $size / $srcH;
        $newH = $size;
        $newW = (int) max(1, round($srcW * $scale));
    }
    $dstX = (int) round(($size - $newW) / 2);
    $dstY = (int) round(($size - $newH) / 2);

    imagealphablending($dst, true);
    imagecopyresampled($dst, $src, $dstX, $dstY, 0, 0, $newW, $newH, $srcW, $srcH);
    imagealphablending($dst, false);
    imagesavealpha($dst, true);
    imagedestroy($src);

    ob_start();
    imagepng($dst, null, 6);
    imagedestroy($dst);
    $binary = ob_get_clean();

    return is_string($binary) && $binary !== '' ? $binary : null;
}

/** @return array<string, mixed> */
function pwa_build_manifest(array $webConfig): array
{
    $title = trim((string) ($webConfig['titulo_web'] ?? 'Directorio'));
    $description = trim((string) ($webConfig['descripcion_web'] ?? ''));
    $hasSplash = pwa_splash_public_url($webConfig) !== null;

    return [
        'id' => '/',
        'name' => $title,
        'short_name' => pwa_short_name($title),
        'description' => $description !== '' ? $description : $title,
        'start_url' => '/',
        'scope' => '/',
        'display' => 'standalone',
        'orientation' => 'portrait-primary',
        'lang' => 'es-PE',
        'dir' => 'ltr',
        'background_color' => $hasSplash ? '#000000' : pwa_background_color(),
        'theme_color' => pwa_theme_color(),
        'prefer_related_applications' => false,
        'icons' => pwa_build_manifest_icons($webConfig),
    ];
}

function pwa_preview_url(?string $path, string $projectRoot, int $version = 0): string
{
    $path = trim((string) $path);
    if ($path === '') {
        return '';
    }
    $rel = ltrim(str_replace('\\', '/', $path), '/');
    $fs = $projectRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
    $url = '/' . $rel;
    $v = $version;
    if ($v <= 0 && is_file($fs)) {
        $v = (int) filemtime($fs);
    }
    if ($v > 0) {
        $url .= '?v=' . $v;
    }
    return $url;
}

function pwa_normalizar_plataforma(string $plataforma): string
{
    $p = strtolower(trim($plataforma));
    $permitidas = ['android', 'ios', 'windows', 'mac', 'linux', 'desktop', 'otro'];
    return in_array($p, $permitidas, true) ? $p : 'otro';
}

function pwa_normalizar_navegador(string $navegador): string
{
    $n = trim($navegador);
    if ($n === '') {
        return '';
    }
    if (mb_strlen($n, 'UTF-8') > 40) {
        $n = mb_substr($n, 0, 40, 'UTF-8');
    }
    return $n;
}

function pwa_etiqueta_plataforma(string $plataforma): string
{
    return match (pwa_normalizar_plataforma($plataforma)) {
        'android' => 'Android',
        'ios' => 'iOS',
        'windows', 'desktop' => 'Windows',
        'mac' => 'macOS',
        'linux' => 'Linux',
        default => 'Otro',
    };
}

/** @return string Clave de agrupación para estadísticas por SO */
function pwa_plataforma_grupo(string $plataforma): string
{
    $p = pwa_normalizar_plataforma($plataforma);
    if ($p === 'desktop') {
        return 'windows';
    }
    return $p;
}

function pwa_normalizar_origen(string $origen): string
{
    return $origen === 'appinstalled' ? 'appinstalled' : 'standalone';
}

function pwa_validar_device_hash(string $hash): bool
{
    return (bool) preg_match('/^[a-f0-9]{64}$/', $hash);
}

function pwa_device_hash_desde_id(string $deviceId): string
{
    $deviceId = trim($deviceId);
    if ($deviceId === '') {
        return '';
    }
    if (strlen($deviceId) > 128) {
        $deviceId = substr($deviceId, 0, 128);
    }
    return hash('sha256', $deviceId);
}

/** @return array{registrada: bool, total: int} */
function pwa_registrar_instalacion(
    PDO $pdo,
    string $deviceHash,
    string $origen,
    string $plataforma,
    ?int $idUsuario = null,
    string $navegador = ''
): array {
    if (!pwa_validar_device_hash($deviceHash)) {
        throw new InvalidArgumentException('Identificador de dispositivo inválido.');
    }

    $origen = pwa_normalizar_origen($origen);
    $plataforma = pwa_normalizar_plataforma($plataforma);
    $navegador = pwa_normalizar_navegador($navegador);
    $idUsuarioVal = $idUsuario !== null && $idUsuario > 0 ? $idUsuario : null;

    $stmtCheck = $pdo->prepare('SELECT id FROM pwa_instalacion WHERE device_hash = ? LIMIT 1');
    $stmtCheck->execute([$deviceHash]);
    $exists = (bool) $stmtCheck->fetchColumn();

    if (!$exists) {
        $stmtInsert = $pdo->prepare(
            'INSERT INTO pwa_instalacion (device_hash, id_usuario, plataforma, navegador, origen)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmtInsert->execute([
            $deviceHash,
            $idUsuarioVal,
            $plataforma,
            $navegador !== '' ? $navegador : null,
            $origen,
        ]);
    } else {
        $stmtUpdate = $pdo->prepare(
            'UPDATE pwa_instalacion
             SET plataforma = ?, navegador = COALESCE(?, navegador), id_usuario = COALESCE(?, id_usuario)
             WHERE device_hash = ?'
        );
        $stmtUpdate->execute([
            $plataforma,
            $navegador !== '' ? $navegador : null,
            $idUsuarioVal,
            $deviceHash,
        ]);
    }

    $total = (int) $pdo->query('SELECT COUNT(*) FROM pwa_instalacion')->fetchColumn();

    return [
        'registrada' => !$exists,
        'total' => $total,
    ];
}

/** @return array{registrada: bool} */
function pwa_registrar_apertura(
    PDO $pdo,
    string $deviceHash,
    string $plataforma,
    ?int $idUsuario = null,
    string $navegador = ''
): array {
    if (!pwa_validar_device_hash($deviceHash)) {
        throw new InvalidArgumentException('Identificador de dispositivo inválido.');
    }

    $plataforma = pwa_normalizar_plataforma($plataforma);
    $navegador = pwa_normalizar_navegador($navegador);
    $idUsuarioVal = $idUsuario !== null && $idUsuario > 0 ? $idUsuario : null;

    $stmtInsert = $pdo->prepare(
        'INSERT INTO pwa_apertura (device_hash, id_usuario, plataforma, navegador)
         VALUES (?, ?, ?, ?)'
    );
    $stmtInsert->execute([
        $deviceHash,
        $idUsuarioVal,
        $plataforma,
        $navegador !== '' ? $navegador : null,
    ]);

    return ['registrada' => true];
}

/** @return array{total: int, hoy: int, mes_actual: int, aperturas_hoy: int, ultima_fecha: ?string} */
function pwa_estadisticas_instalacion(PDO $pdo): array
{
    $vacío = [
        'total' => 0,
        'hoy' => 0,
        'mes_actual' => 0,
        'aperturas_hoy' => 0,
        'ultima_fecha' => null,
    ];

    try {
        $total = (int) $pdo->query('SELECT COUNT(*) FROM pwa_instalacion')->fetchColumn();
        $hoy = (int) $pdo->query(
            'SELECT COUNT(*) FROM pwa_instalacion WHERE DATE(creado_en) = CURDATE()'
        )->fetchColumn();
        $mesActual = (int) $pdo->query(
            "SELECT COUNT(*) FROM pwa_instalacion
             WHERE YEAR(creado_en) = YEAR(CURRENT_DATE())
               AND MONTH(creado_en) = MONTH(CURRENT_DATE())"
        )->fetchColumn();
        $aperturasHoy = 0;
        $tablaApertura = (bool) $pdo->query("SHOW TABLES LIKE 'pwa_apertura'")->fetchColumn();
        if ($tablaApertura) {
            $aperturasHoy = (int) $pdo->query(
                'SELECT COUNT(*) FROM pwa_apertura WHERE DATE(abierto_en) = CURDATE()'
            )->fetchColumn();
        }
        $ultima = $pdo->query('SELECT MAX(creado_en) FROM pwa_instalacion')->fetchColumn();
        $ultimaFecha = $ultima ? (string) $ultima : null;
    } catch (Throwable $e) {
        return $vacío;
    }

    return [
        'total' => $total,
        'hoy' => $hoy,
        'mes_actual' => $mesActual,
        'aperturas_hoy' => $aperturasHoy,
        'ultima_fecha' => $ultimaFecha,
    ];
}

/**
 * KPIs PWA para el dashboard admin.
 *
 * @return array{total: int, hoy: int, mes: int, aperturas_hoy: int}
 */
function pwa_estadisticas_kpis(PDO $pdo): array
{
    $stats = pwa_estadisticas_instalacion($pdo);

    return [
        'total' => $stats['total'],
        'hoy' => $stats['hoy'],
        'mes' => $stats['mes_actual'],
        'aperturas_hoy' => $stats['aperturas_hoy'],
    ];
}

/**
 * @return list<array{plataforma: string, etiqueta: string, total: int}>
 */
function pwa_resumen_por_plataforma(PDO $pdo): array
{
    $porPlataforma = [];

    try {
        $rowsPlat = $pdo->query(
            'SELECT plataforma, COUNT(*) AS total FROM pwa_instalacion GROUP BY plataforma'
        )->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $agrupado = [];
        foreach ($rowsPlat as $row) {
            $grupo = pwa_plataforma_grupo((string) ($row['plataforma'] ?? 'otro'));
            $agrupado[$grupo] = ($agrupado[$grupo] ?? 0) + (int) ($row['total'] ?? 0);
        }
        arsort($agrupado);
        foreach ($agrupado as $grupo => $totalGrupo) {
            $porPlataforma[] = [
                'plataforma' => $grupo,
                'etiqueta' => pwa_etiqueta_plataforma($grupo),
                'total' => $totalGrupo,
            ];
        }
    } catch (Throwable $e) {
        error_log('pwa_resumen_por_plataforma: ' . $e->getMessage());
    }

    return $porPlataforma;
}

function pwa_contar_instalaciones(PDO $pdo): int
{
    try {
        return (int) $pdo->query('SELECT COUNT(*) FROM pwa_instalacion')->fetchColumn();
    } catch (Throwable $e) {
        return 0;
    }
}

/**
 * @return list<array{fecha: string, plataforma: string, navegador: string}>
 */
function pwa_listar_instalaciones(PDO $pdo, int $offset, int $limit): array
{
    $ultimas = [];
    $offset = max(0, $offset);
    $limit = max(1, min(100, $limit));

    try {
        $stmt = $pdo->query(
            "SELECT creado_en, plataforma, navegador
             FROM pwa_instalacion
             ORDER BY creado_en DESC
             LIMIT {$limit} OFFSET {$offset}"
        );
        $rowsUltimas = $stmt ? ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
        foreach ($rowsUltimas as $row) {
            $ultimas[] = [
                'fecha' => (string) ($row['creado_en'] ?? ''),
                'plataforma' => pwa_etiqueta_plataforma((string) ($row['plataforma'] ?? 'otro')),
                'navegador' => trim((string) ($row['navegador'] ?? '')) !== ''
                    ? (string) $row['navegador']
                    : '—',
            ];
        }
    } catch (Throwable $e) {
        error_log('pwa_listar_instalaciones: ' . $e->getMessage());
    }

    return $ultimas;
}

/**
 * @deprecated Usar pwa_estadisticas_kpis + listados paginados en el dashboard.
 *
 * @return array{
 *   total: int,
 *   hoy: int,
 *   mes: int,
 *   aperturas_hoy: int,
 *   por_plataforma: list<array{plataforma: string, etiqueta: string, total: int}>,
 *   ultimas: list<array{fecha: string, plataforma: string, navegador: string}>
 * }
 */
function pwa_estadisticas_dashboard(PDO $pdo, int $ultimasLimit = 15): array
{
    $kpis = pwa_estadisticas_kpis($pdo);

    return array_merge($kpis, [
        'por_plataforma' => pwa_resumen_por_plataforma($pdo),
        'ultimas' => pwa_listar_instalaciones($pdo, 0, max(1, min(50, $ultimasLimit))),
    ]);
}
