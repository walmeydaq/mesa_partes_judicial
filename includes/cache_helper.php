<?php
declare(strict_types=1);

/**
 * Caché de aplicación: Memcached en producción (Banahosting) con fallback a archivos locales.
 */

if (!function_exists('cache_data_dir')) {
    function cache_data_dir(): string
    {
        $dir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'core' . DIRECTORY_SEPARATOR . 'cache' . DIRECTORY_SEPARATOR . 'data';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        return $dir;
    }
}

if (!function_exists('cache_normalize_key')) {
    function cache_normalize_key(string $key): string
    {
        $safe = preg_replace('/[^A-Za-z0-9_\-:.]/', '_', $key) ?: 'default';

        return 'chincha_' . $safe;
    }
}

if (!function_exists('cache_memcached_client')) {
    function cache_memcached_client(): ?Memcached
    {
        static $client = null;
        static $resolved = false;

        if ($resolved) {
            return $client;
        }
        $resolved = true;

        if (!class_exists('Memcached')) {
            return null;
        }

        $host = '127.0.0.1';
        $port = 11211;

        $configFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'core' . DIRECTORY_SEPARATOR . 'cache_config.php';
        if (is_file($configFile)) {
            $cfg = require $configFile;
            if (is_array($cfg)) {
                if (!empty($cfg['host'])) {
                    $host = (string) $cfg['host'];
                }
                if (isset($cfg['port'])) {
                    $port = (int) $cfg['port'];
                }
            }
        }

        try {
            $mem = new Memcached();
            if ($mem->getServerList() === []) {
                if (str_starts_with($host, '/')) {
                    $mem->addServer('unix://' . $host, 0);
                } else {
                    $mem->addServer($host, $port);
                }
            }
            if ($mem->getVersion() === false) {
                return null;
            }
            $client = $mem;
        } catch (Throwable $e) {
            error_log('cache_memcached_client: ' . $e->getMessage());
            $client = null;
        }

        return $client;
    }
}

if (!function_exists('cache_file_path')) {
    function cache_file_path(string $key): string
    {
        return cache_data_dir() . DIRECTORY_SEPARATOR . hash('sha256', cache_normalize_key($key)) . '.json';
    }
}

if (!function_exists('cache_get')) {
    function cache_get(string $key): mixed
    {
        $normalized = cache_normalize_key($key);
        $mem = cache_memcached_client();
        if ($mem instanceof Memcached) {
            $value = $mem->get($normalized);
            if ($value !== false || $mem->getResultCode() === Memcached::RES_SUCCESS) {
                return $value;
            }
        }

        $file = cache_file_path($key);
        if (!is_file($file)) {
            return null;
        }

        $raw = @file_get_contents($file);
        if ($raw === false || $raw === '') {
            return null;
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded) || !isset($decoded['expires'], $decoded['payload'])) {
            @unlink($file);

            return null;
        }

        if ((int) $decoded['expires'] < time()) {
            @unlink($file);

            return null;
        }

        return $decoded['payload'];
    }
}

if (!function_exists('cache_set')) {
    function cache_set(string $key, mixed $value, int $ttlSeconds = 300): bool
    {
        $ttlSeconds = max(1, $ttlSeconds);
        $normalized = cache_normalize_key($key);
        $stored = false;

        $mem = cache_memcached_client();
        if ($mem instanceof Memcached) {
            $stored = $mem->set($normalized, $value, $ttlSeconds);
        }

        $filePayload = json_encode([
            'cache_key' => $normalized,
            'expires' => time() + $ttlSeconds,
            'payload' => $value,
        ], JSON_UNESCAPED_UNICODE);

        if ($filePayload !== false) {
            $written = @file_put_contents(cache_file_path($key), $filePayload, LOCK_EX);
            $stored = $stored || $written !== false;
        }

        return $stored;
    }
}

if (!function_exists('cache_delete')) {
    function cache_delete(string $key): bool
    {
        $normalized = cache_normalize_key($key);
        $deleted = false;

        $mem = cache_memcached_client();
        if ($mem instanceof Memcached) {
            $deleted = $mem->delete($normalized);
        }

        $file = cache_file_path($key);
        if (is_file($file)) {
            $deleted = @unlink($file) || $deleted;
        }

        return $deleted;
    }
}

if (!function_exists('cache_remember')) {
    /**
     * @template T
     * @param callable():T $callback
     * @return T
     */
    function cache_remember(string $key, int $ttlSeconds, callable $callback): mixed
    {
        $cached = cache_get($key);
        if ($cached !== null) {
            return $cached;
        }

        $value = $callback();
        cache_set($key, $value, $ttlSeconds);

        return $value;
    }
}

if (!function_exists('cache_delete_prefix')) {
    /**
     * Invalida entradas de caché en disco cuyo nombre lógico empieza con $prefix.
     */
    function cache_delete_prefix(string $prefix): int
    {
        $deleted = 0;
        $dir = cache_data_dir();
        $needle = cache_normalize_key($prefix);

        foreach (glob($dir . DIRECTORY_SEPARATOR . '*.json') ?: [] as $file) {
            $raw = @file_get_contents($file);
            if ($raw === false) {
                continue;
            }
            $decoded = json_decode($raw, true);
            if (!is_array($decoded) || empty($decoded['cache_key'])) {
                continue;
            }
            if (str_starts_with((string) $decoded['cache_key'], $needle)) {
                if (@unlink($file)) {
                    $deleted++;
                }
            }
        }

        return $deleted;
    }
}

if (!function_exists('cache_flush_all')) {
    /**
     * Vacía la caché de aplicación (archivos en core/cache/data y claves Memcached asociadas).
     * No toca core/cache/rl (rate limits / seguridad).
     *
     * @return array{files_deleted:int, memcached_deleted:int, memcached_available:bool}
     */
    function cache_flush_all(): array
    {
        $filesDeleted = 0;
        $memDeleted = 0;
        $dir = cache_data_dir();
        $mem = cache_memcached_client();
        $memAvailable = $mem instanceof Memcached;

        foreach (glob($dir . DIRECTORY_SEPARATOR . '*.json') ?: [] as $file) {
            if (!is_file($file)) {
                continue;
            }
            $raw = @file_get_contents($file);
            if ($raw !== false && $raw !== '') {
                $decoded = json_decode($raw, true);
                if (is_array($decoded) && !empty($decoded['cache_key']) && $memAvailable) {
                    if ($mem->delete((string) $decoded['cache_key'])) {
                        $memDeleted++;
                    }
                }
            }
            if (@unlink($file)) {
                $filesDeleted++;
            }
        }

        return [
            'files_deleted' => $filesDeleted,
            'memcached_deleted' => $memDeleted,
            'memcached_available' => $memAvailable,
        ];
    }
}

if (!function_exists('cache_invalidate_directorio_listar')) {
    function cache_invalidate_directorio_listar(): int
    {
        return cache_delete_prefix('directorio_listar:');
    }
}

if (!function_exists('cache_invalidate_rubros')) {
    function cache_invalidate_rubros(): void
    {
        cache_delete('directorio_rubros:v1');
        cache_delete('directorio_rubros:v2');
        cache_delete('directorio_grupos_rubros:v1');
        cache_delete('directorio_grupos_rubros:v2');
        cache_delete('directorio_grupos_rubros:portada:v1');
    }
}

if (!function_exists('cache_invalidate_distritos')) {
    function cache_invalidate_distritos(): void
    {
        cache_delete('directorio_distritos:v1');
    }
}

if (!function_exists('cache_invalidate_config')) {
    function cache_invalidate_config(): void
    {
        cache_delete('config_web:v1');
        cache_delete_prefix('sitemap_xml_v2:');
    }
}

if (!function_exists('cache_invalidate_guia_listar')) {
    function cache_invalidate_guia_listar(): int
    {
        return cache_delete_prefix('guia_turistica_listar:');
    }
}

if (!function_exists('cache_invalidate_publicaciones_feed')) {
    function cache_invalidate_publicaciones_feed(): int
    {
        return cache_delete_prefix('directorio_publicacion_feed:')
            + cache_delete_prefix('directorio_publicacion_feed_v2:')
            + cache_delete_prefix('directorio_publicacion_feed_v3:');
    }
}

if (!function_exists('cache_invalidate_directorio_afiliado_related')) {
    function cache_invalidate_directorio_afiliado_related(): void
    {
        cache_invalidate_directorio_listar();
    }
}

if (!function_exists('cache_send_public_headers')) {
    function cache_send_public_headers(int $ttlSeconds = 120): void
    {
        $ttlSeconds = max(1, $ttlSeconds);
        if (headers_sent()) {
            return;
        }
        header('Cache-Control: public, max-age=' . $ttlSeconds);
        header('X-LiteSpeed-Cache: public, max-age=' . $ttlSeconds);
    }
}
