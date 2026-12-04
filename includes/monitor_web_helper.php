<?php
declare(strict_types=1);

/** Umbrales de alerta (bytes salvo disco_pct). */
const MONITOR_WEB_TABLE_BYTES_ALTA = 500 * 1024 * 1024;
const MONITOR_WEB_TABLE_BYTES_MEDIA = 100 * 1024 * 1024;
const MONITOR_WEB_IMG_TOTAL_BYTES_MEDIA = 2 * 1024 * 1024 * 1024;
const MONITOR_WEB_IMG_SUBDIR_BYTES_MEDIA = 500 * 1024 * 1024;
const MONITOR_WEB_CACHE_BYTES_BAJA = 100 * 1024 * 1024;
const MONITOR_WEB_DISK_FREE_PCT_ALTA = 10;
const MONITOR_WEB_MAX_FILES_SCAN = 50000;
const MONITOR_WEB_PHP_MIN_VERSION = '8.1.0';

/**
 * @return list<string>
 */
function monitor_web_directory_whitelist(): array
{
    $dirs = [
        'img/publicaciones',
        'img/afiliados',
        'img/productos',
        'img/usuarios',
        'img/eventos_locales',
        'img/eventos',
        'img/ofertas_trabajo',
        'img/guia_turistica',
        'img/banners',
        'img/vouchers',
        'img/devoluciones',
        'img/configuracion',
        'img/fondo',
        'img/pwa',
        'img/catalogo_fondos',
        'img/categorias',
        'img/subcategorias',
        'img/asociados',
        'img/repartidores',
        'img/banner',
        'core/cache/data',
        'core/cache/rl',
    ];

    if (!function_exists('sorteos_media_monitor_dirs')) {
        require_once __DIR__ . '/sorteos_media_helper.php';
    }
    foreach (sorteos_media_monitor_dirs() as $sorteoDir) {
        $sorteoDir = rtrim(str_replace('\\', '/', $sorteoDir), '/');
        if (!in_array($sorteoDir, $dirs, true)) {
            $dirs[] = $sorteoDir;
        }
    }

    return $dirs;
}

function monitor_web_project_root(): string
{
    return dirname(__DIR__);
}

function monitor_web_format_bytes(int $bytes): string
{
    if ($bytes < 0) {
        $bytes = 0;
    }
    if ($bytes < 1024) {
        return $bytes . ' B';
    }
    if ($bytes < 1024 * 1024) {
        return number_format($bytes / 1024, 1, '.', '') . ' KB';
    }
    if ($bytes < 1024 * 1024 * 1024) {
        return number_format($bytes / (1024 * 1024), 2, '.', '') . ' MB';
    }
    return number_format($bytes / (1024 * 1024 * 1024), 2, '.', '') . ' GB';
}

function monitor_web_table_nivel(int $totalBytes): string
{
    if ($totalBytes >= MONITOR_WEB_TABLE_BYTES_ALTA) {
        return 'alta';
    }
    if ($totalBytes >= MONITOR_WEB_TABLE_BYTES_MEDIA) {
        return 'media';
    }
    return 'ok';
}

/**
 * @return array{ok:bool,realpath?:string}
 */
function monitor_web_resolve_safe_dir(string $projectRoot, string $relativeDir): array
{
    $relativeDir = trim(str_replace('\\', '/', $relativeDir), '/');
    if ($relativeDir === '' || str_contains($relativeDir, '..')) {
        return ['ok' => false];
    }

    $allowed = false;
    foreach (monitor_web_directory_whitelist() as $prefix) {
        if ($relativeDir === $prefix || str_starts_with($relativeDir, $prefix . '/')) {
            $allowed = true;
            break;
        }
    }
    if ($relativeDir === 'img') {
        $allowed = true;
    }
    if (!$allowed) {
        return ['ok' => false];
    }

    $rootReal = realpath($projectRoot);
    $targetReal = realpath($projectRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativeDir));
    if ($rootReal === false || $targetReal === false || !is_dir($targetReal)) {
        return ['ok' => false];
    }
    if (!str_starts_with($targetReal, $rootReal)) {
        return ['ok' => false];
    }

    return ['ok' => true, 'realpath' => $targetReal];
}

/**
 * @return array{bytes:int,files:int,dirs:int,truncado:bool,exists:bool}
 */
function monitor_web_dir_usage(string $projectRoot, string $relativeDir): array
{
    $resolved = monitor_web_resolve_safe_dir($projectRoot, $relativeDir);
    if (!$resolved['ok'] || empty($resolved['realpath'])) {
        return ['bytes' => 0, 'files' => 0, 'dirs' => 0, 'truncado' => false, 'exists' => false];
    }

    $targetReal = $resolved['realpath'];
    $bytes = 0;
    $files = 0;
    $dirs = 0;
    $truncado = false;

    try {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($targetReal, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );
        foreach ($iterator as $item) {
            if ($item->isDir()) {
                $dirs++;
                continue;
            }
            if (!$item->isFile()) {
                continue;
            }
            $files++;
            $bytes += (int) $item->getSize();
            if ($files >= MONITOR_WEB_MAX_FILES_SCAN) {
                $truncado = true;
                break;
            }
        }
    } catch (Throwable) {
        return ['bytes' => 0, 'files' => 0, 'dirs' => 0, 'truncado' => false, 'exists' => true];
    }

    return [
        'bytes' => $bytes,
        'files' => $files,
        'dirs' => $dirs,
        'truncado' => $truncado,
        'exists' => true,
    ];
}

/**
 * @return list<array<string,mixed>>
 */
function monitor_web_fetch_tables(PDO $pdo): array
{
    $sql = "SELECT TABLE_NAME AS table_name,
                   ENGINE AS engine,
                   TABLE_ROWS AS approx_rows,
                   DATA_LENGTH AS data_bytes,
                   INDEX_LENGTH AS index_bytes,
                   DATA_FREE AS data_free_bytes,
                   UPDATE_TIME AS update_time
            FROM information_schema.TABLES
            WHERE TABLE_SCHEMA = DATABASE()
            ORDER BY (DATA_LENGTH + INDEX_LENGTH) DESC";

    $rows = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    $out = [];
    foreach ($rows as $row) {
        $dataBytes = (int) ($row['data_bytes'] ?? 0);
        $indexBytes = (int) ($row['index_bytes'] ?? 0);
        $totalBytes = $dataBytes + $indexBytes;
        $out[] = [
            'table_name' => (string) ($row['table_name'] ?? ''),
            'engine' => (string) ($row['engine'] ?? ''),
            'approx_rows' => (int) ($row['approx_rows'] ?? 0),
            'data_bytes' => $dataBytes,
            'index_bytes' => $indexBytes,
            'total_bytes' => $totalBytes,
            'data_free_bytes' => (int) ($row['data_free_bytes'] ?? 0),
            'update_time' => $row['update_time'] ?? null,
            'data_human' => monitor_web_format_bytes($dataBytes),
            'index_human' => monitor_web_format_bytes($indexBytes),
            'total_human' => monitor_web_format_bytes($totalBytes),
            'nivel' => monitor_web_table_nivel($totalBytes),
        ];
    }

    return $out;
}

/**
 * @return array{total_img_bytes:int,folders:list<array<string,mixed>>}
 */
function monitor_web_scan_directories(string $projectRoot): array
{
    $imgTotal = monitor_web_dir_usage($projectRoot, 'img');
    $totalImgBytes = $imgTotal['bytes'];
    $folders = [];

    foreach (monitor_web_directory_whitelist() as $relative) {
        $usage = monitor_web_dir_usage($projectRoot, $relative);
        $bytes = (int) $usage['bytes'];
        $pctImg = $totalImgBytes > 0 ? round(($bytes / $totalImgBytes) * 100, 1) : 0.0;
        $folders[] = [
            'path' => $relative,
            'bytes' => $bytes,
            'size_human' => monitor_web_format_bytes($bytes),
            'files' => (int) $usage['files'],
            'dirs' => (int) $usage['dirs'],
            'truncado' => (bool) $usage['truncado'],
            'exists' => (bool) $usage['exists'],
            'pct_img' => $pctImg,
            'nivel' => str_starts_with($relative, 'img/')
                && $bytes >= MONITOR_WEB_IMG_SUBDIR_BYTES_MEDIA
                ? 'media'
                : 'ok',
        ];
    }

    usort($folders, static fn(array $a, array $b): int => $b['bytes'] <=> $a['bytes']);

    return [
        'total_img_bytes' => $totalImgBytes,
        'total_img_human' => monitor_web_format_bytes($totalImgBytes),
        'total_img_files' => $imgTotal['files'],
        'total_img_truncado' => $imgTotal['truncado'],
        'folders' => $folders,
    ];
}

/**
 * @return array<string,mixed>
 */
function monitor_web_database_totals(PDO $pdo): array
{
    $row = $pdo->query(
        "SELECT COUNT(*) AS table_count,
                COALESCE(SUM(DATA_LENGTH), 0) AS data_bytes,
                COALESCE(SUM(INDEX_LENGTH), 0) AS index_bytes,
                COALESCE(SUM(DATA_LENGTH + INDEX_LENGTH), 0) AS total_bytes
         FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE()"
    )->fetch(PDO::FETCH_ASSOC) ?: [];

    $totalBytes = (int) ($row['total_bytes'] ?? 0);

    return [
        'table_count' => (int) ($row['table_count'] ?? 0),
        'data_bytes' => (int) ($row['data_bytes'] ?? 0),
        'index_bytes' => (int) ($row['index_bytes'] ?? 0),
        'total_bytes' => $totalBytes,
        'total_human' => monitor_web_format_bytes($totalBytes),
    ];
}

/**
 * @return array<string,mixed>
 */
function monitor_web_sistema_checks(string $projectRoot): array
{
    require_once __DIR__ . '/cache_helper.php';

    $cacheData = monitor_web_dir_usage($projectRoot, 'core/cache/data');
    $cacheRl = monitor_web_dir_usage($projectRoot, 'core/cache/rl');
    $cacheDataPath = $projectRoot . DIRECTORY_SEPARATOR . 'core' . DIRECTORY_SEPARATOR . 'cache' . DIRECTORY_SEPARATOR . 'data';
    $cacheWritable = is_dir($cacheDataPath) && is_writable($cacheDataPath);

    $memcachedConfigured = is_file($projectRoot . DIRECTORY_SEPARATOR . 'core' . DIRECTORY_SEPARATOR . 'cache_config.php');
    $memcachedClient = cache_memcached_client();
    $memcachedOk = $memcachedClient !== null;
    $memcachedPing = false;
    if ($memcachedClient !== null) {
        $stats = @$memcachedClient->getStats();
        $memcachedPing = is_array($stats) && $stats !== [];
    }

    $extensions = ['pdo_mysql', 'gd', 'mbstring', 'fileinfo'];
    $extStatus = [];
    foreach ($extensions as $ext) {
        $extStatus[$ext] = extension_loaded($ext);
    }

    $phpOk = version_compare(PHP_VERSION, MONITOR_WEB_PHP_MIN_VERSION, '>=');
    $diskFree = @disk_free_space($projectRoot);
    $diskTotal = @disk_total_space($projectRoot);
    $diskFreePct = null;
    if (is_int($diskFree) || is_float($diskFree)) {
        if (is_int($diskTotal) || is_float($diskTotal)) {
            if ($diskTotal > 0) {
                $diskFreePct = round(($diskFree / $diskTotal) * 100, 1);
            }
        }
    }

    $checks = [
        [
            'codigo' => 'php_version',
            'label' => 'Versión PHP',
            'valor' => PHP_VERSION,
            'ok' => $phpOk,
            'detalle' => $phpOk
                ? 'Versión compatible (mín. ' . MONITOR_WEB_PHP_MIN_VERSION . ')'
                : 'Se recomienda PHP ' . MONITOR_WEB_PHP_MIN_VERSION . ' o superior',
        ],
        [
            'codigo' => 'memory_limit',
            'label' => 'memory_limit',
            'valor' => (string) ini_get('memory_limit'),
            'ok' => true,
            'detalle' => 'Límite de memoria por script',
        ],
        [
            'codigo' => 'upload_max_filesize',
            'label' => 'upload_max_filesize',
            'valor' => (string) ini_get('upload_max_filesize'),
            'ok' => true,
            'detalle' => 'Tamaño máximo de subida',
        ],
        [
            'codigo' => 'opcache',
            'label' => 'OPcache',
            'valor' => function_exists('opcache_get_status') && @opcache_get_status(false) ? 'Activo' : 'Inactivo',
            'ok' => function_exists('opcache_get_status') && @opcache_get_status(false),
            'detalle' => 'Caché de bytecode PHP',
        ],
        [
            'codigo' => 'cache_writable',
            'label' => 'Caché archivo escribible',
            'valor' => $cacheWritable ? 'Sí' : 'No',
            'ok' => $cacheWritable,
            'detalle' => 'core/cache/data',
        ],
        [
            'codigo' => 'memcached',
            'label' => 'Memcached',
            'valor' => $memcachedOk
                ? ($memcachedPing ? 'Conectado' : 'Sin respuesta')
                : ($memcachedConfigured ? 'Configurado / no conecta' : 'No configurado'),
            'ok' => !$memcachedConfigured || ($memcachedOk && $memcachedPing),
            'detalle' => $memcachedConfigured
                ? 'cache_config.php presente'
                : 'Usando solo caché en archivos',
        ],
    ];

    foreach ($extStatus as $ext => $loaded) {
        $checks[] = [
            'codigo' => 'ext_' . $ext,
            'label' => 'Extensión ' . $ext,
            'valor' => $loaded ? 'Cargada' : 'No disponible',
            'ok' => $loaded,
            'detalle' => $loaded ? 'Requerida por el proyecto' : 'Falta extensión PHP',
        ];
    }

    return [
        'checks' => $checks,
        'cache_data_bytes' => (int) $cacheData['bytes'],
        'cache_data_human' => monitor_web_format_bytes((int) $cacheData['bytes']),
        'cache_rl_bytes' => (int) $cacheRl['bytes'],
        'cache_rl_human' => monitor_web_format_bytes((int) $cacheRl['bytes']),
        'disk_free_bytes' => is_int($diskFree) || is_float($diskFree) ? (int) $diskFree : null,
        'disk_total_bytes' => is_int($diskTotal) || is_float($diskTotal) ? (int) $diskTotal : null,
        'disk_free_human' => is_int($diskFree) || is_float($diskFree) ? monitor_web_format_bytes((int) $diskFree) : '—',
        'disk_total_human' => is_int($diskTotal) || is_float($diskTotal) ? monitor_web_format_bytes((int) $diskTotal) : '—',
        'disk_free_pct' => $diskFreePct,
        'memcached_configured' => $memcachedConfigured,
        'memcached_ok' => $memcachedOk && $memcachedPing,
    ];
}

/**
 * @param list<array<string,mixed>> $tables
 * @param array<string,mixed> $directories
 * @param array<string,mixed> $sistema
 * @return list<array<string,mixed>>
 */
function monitor_web_build_criticos(array $tables, array $directories, array $sistema): array
{
    $alertas = [];

    foreach ($tables as $t) {
        $totalBytes = (int) ($t['total_bytes'] ?? 0);
        $name = (string) ($t['table_name'] ?? '');
        if ($totalBytes >= MONITOR_WEB_TABLE_BYTES_ALTA) {
            $alertas[] = [
                'nivel' => 'alta',
                'codigo' => 'table_size_alta',
                'titulo' => 'Tabla muy grande: ' . $name,
                'detalle' => 'Tamaño total: ' . monitor_web_format_bytes($totalBytes),
                'recomendacion' => 'Revise índices, archivado o limpieza de datos históricos en esta tabla.',
            ];
        } elseif ($totalBytes >= MONITOR_WEB_TABLE_BYTES_MEDIA) {
            $alertas[] = [
                'nivel' => 'media',
                'codigo' => 'table_size_media',
                'titulo' => 'Tabla con alto volumen: ' . $name,
                'detalle' => 'Tamaño total: ' . monitor_web_format_bytes($totalBytes),
                'recomendacion' => 'Monitoree el crecimiento y planifique mantenimiento si sigue aumentando.',
            ];
        }
    }

    $totalImg = (int) ($directories['total_img_bytes'] ?? 0);
    if ($totalImg >= MONITOR_WEB_IMG_TOTAL_BYTES_MEDIA) {
        $alertas[] = [
            'nivel' => 'media',
            'codigo' => 'img_total',
            'titulo' => 'Almacenamiento de imágenes elevado',
            'detalle' => 'Total img/: ' . monitor_web_format_bytes($totalImg),
            'recomendacion' => 'Revise carpetas con más peso y políticas de retención de archivos.',
        ];
    }

    foreach ($directories['folders'] ?? [] as $folder) {
        if (!str_starts_with((string) ($folder['path'] ?? ''), 'img/')) {
            continue;
        }
        $bytes = (int) ($folder['bytes'] ?? 0);
        if ($bytes >= MONITOR_WEB_IMG_SUBDIR_BYTES_MEDIA) {
            $alertas[] = [
                'nivel' => 'media',
                'codigo' => 'img_subdir',
                'titulo' => 'Carpeta img pesada: ' . ($folder['path'] ?? ''),
                'detalle' => monitor_web_format_bytes($bytes) . ' · ' . (int) ($folder['files'] ?? 0) . ' archivos',
                'recomendacion' => 'Valide imágenes antiguas o duplicadas en esta carpeta.',
            ];
        }
    }

    $cacheBytes = (int) ($sistema['cache_data_bytes'] ?? 0);
    if ($cacheBytes >= MONITOR_WEB_CACHE_BYTES_BAJA) {
        $alertas[] = [
            'nivel' => 'baja',
            'codigo' => 'cache_size',
            'titulo' => 'Caché en archivos grande',
            'detalle' => 'core/cache/data: ' . monitor_web_format_bytes($cacheBytes),
            'recomendacion' => 'Revise TTL de caché; los datos expiran solos según configuración.',
        ];
    }

    $diskPct = $sistema['disk_free_pct'] ?? null;
    if ($diskPct !== null && $diskPct < MONITOR_WEB_DISK_FREE_PCT_ALTA) {
        $alertas[] = [
            'nivel' => 'alta',
            'codigo' => 'disk_low',
            'titulo' => 'Poco espacio en disco',
            'detalle' => 'Libre: ' . ($sistema['disk_free_human'] ?? '—') . ' (' . $diskPct . '%)',
            'recomendacion' => 'Libere espacio en el servidor o amplíe almacenamiento.',
        ];
    }

    if (!empty($sistema['memcached_configured']) && empty($sistema['memcached_ok'])) {
        $alertas[] = [
            'nivel' => 'media',
            'codigo' => 'memcached_down',
            'titulo' => 'Memcached no responde',
            'detalle' => 'Existe cache_config.php pero no hay conexión activa.',
            'recomendacion' => 'Inicie el servicio Memcached o revise core/cache_config.php.',
        ];
    }

    foreach ($sistema['checks'] ?? [] as $check) {
        if (!empty($check['ok'])) {
            continue;
        }
        $codigo = (string) ($check['codigo'] ?? '');
        if ($codigo === 'memcached' || $codigo === 'opcache') {
            continue;
        }
        $alertas[] = [
            'nivel' => in_array($codigo, ['php_version', 'cache_writable', 'ext_pdo_mysql', 'ext_gd'], true) ? 'alta' : 'media',
            'codigo' => 'check_' . $codigo,
            'titulo' => (string) ($check['label'] ?? 'Check'),
            'detalle' => (string) ($check['detalle'] ?? ''),
            'recomendacion' => 'Corrija la configuración del servidor según el requisito indicado.',
        ];
    }

    $orden = ['alta' => 0, 'media' => 1, 'baja' => 2];
    usort($alertas, static function (array $a, array $b) use ($orden): int {
        $na = $orden[$a['nivel'] ?? 'baja'] ?? 3;
        $nb = $orden[$b['nivel'] ?? 'baja'] ?? 3;
        return $na <=> $nb;
    });

    return $alertas;
}

/**
 * @return array<string,mixed>
 */
function monitor_web_build_resumen(PDO $pdo, string $projectRoot, array $dbTotals, array $directories, array $sistema): array
{
    return [
        'db_total_bytes' => $dbTotals['total_bytes'],
        'db_total_human' => $dbTotals['total_human'],
        'db_table_count' => $dbTotals['table_count'],
        'img_total_bytes' => $directories['total_img_bytes'],
        'img_total_human' => $directories['total_img_human'],
        'cache_data_bytes' => $sistema['cache_data_bytes'],
        'cache_data_human' => $sistema['cache_data_human'],
        'disk_free_human' => $sistema['disk_free_human'],
        'disk_total_human' => $sistema['disk_total_human'],
        'disk_free_pct' => $sistema['disk_free_pct'],
        'php_version' => PHP_VERSION,
        'memcached_ok' => !empty($sistema['memcached_ok']),
        'memcached_configured' => !empty($sistema['memcached_configured']),
        'ip_ban_activos' => (function_exists('ip_ban_count_active') ? ip_ban_count_active() : 0),
        'scanned_at' => date('Y-m-d H:i:s'),
    ];
}

/**
 * @return array<string,mixed>
 */
function monitor_web_collect_all(PDO $pdo): array
{
    require_once __DIR__ . '/ip_ban_helper.php';
    $projectRoot = monitor_web_project_root();
    $tables = monitor_web_fetch_tables($pdo);
    $dbTotals = monitor_web_database_totals($pdo);
    $directories = monitor_web_scan_directories($projectRoot);
    $sistema = monitor_web_sistema_checks($projectRoot);
    $criticos = monitor_web_build_criticos($tables, $directories, $sistema);
    $resumen = monitor_web_build_resumen($pdo, $projectRoot, $dbTotals, $directories, $sistema);

    return [
        'resumen' => $resumen,
        'tables' => $tables,
        'directories' => $directories,
        'sistema' => $sistema,
        'criticos' => $criticos,
        'scanned_at' => $resumen['scanned_at'],
    ];
}
