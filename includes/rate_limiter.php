<?php
declare(strict_types=1);

/**
 * Rate limiter: Memcached/archivos vía cache_helper con fallback a archivos locales.
 */

require_once __DIR__ . '/cache_helper.php';

if (!function_exists('rate_limit_dir')) {
    function rate_limit_dir(): string
    {
        $dir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'core' . DIRECTORY_SEPARATOR . 'cache' . DIRECTORY_SEPARATOR . 'rl';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        return $dir;
    }
}

if (!function_exists('rate_limit_storage_key')) {
    function rate_limit_storage_key(string $action, string $clientIp): string
    {
        $safeAction = preg_replace('/[^A-Za-z0-9_\-]/', '', $action) ?: 'default';
        $ipHash = substr(hash('sha256', $clientIp ?: 'unknown'), 0, 32);

        return 'rl:' . $safeAction . ':' . $ipHash;
    }
}

if (!function_exists('rate_limit_file_path')) {
    function rate_limit_file_path(string $action, string $clientIp): string
    {
        $safeAction = preg_replace('/[^A-Za-z0-9_\-]/', '', $action) ?: 'default';
        $key = $safeAction . '_' . substr(hash('sha256', $clientIp ?: 'unknown'), 0, 32);

        return rate_limit_dir() . DIRECTORY_SEPARATOR . $key . '.json';
    }
}

if (!function_exists('rate_limit_load_hits')) {
    /**
     * @return list<int>
     */
    function rate_limit_load_hits(string $storageKey, string $action, string $clientIp, int $windowSec, int $now): array
    {
        $hits = cache_get($storageKey);
        if (is_array($hits)) {
            $filtered = [];
            foreach ($hits as $ts) {
                if (is_int($ts) && ($now - $ts) < $windowSec) {
                    $filtered[] = $ts;
                }
            }

            return $filtered;
        }

        $file = rate_limit_file_path($action, $clientIp);
        if (!is_file($file)) {
            return [];
        }

        $raw = @file_get_contents($file);
        if ($raw === false) {
            return [];
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return [];
        }

        $filtered = [];
        foreach ($decoded as $ts) {
            if (is_int($ts) && ($now - $ts) < $windowSec) {
                $filtered[] = $ts;
            }
        }

        return $filtered;
    }
}

if (!function_exists('rate_limit_store_hits')) {
    /**
     * @param list<int> $hits
     */
    function rate_limit_store_hits(string $storageKey, string $action, string $clientIp, array $hits, int $windowSec): void
    {
        if (!cache_set($storageKey, $hits, max($windowSec, 60))) {
            @file_put_contents(
                rate_limit_file_path($action, $clientIp),
                json_encode($hits),
                LOCK_EX
            );
        }
    }
}

if (!function_exists('rate_limit_hit')) {
    /**
     * @return array{blocked:bool, hits:int, retry_after:int}
     */
    function rate_limit_hit(string $action, string $clientIp, int $maxHits = 5, int $windowSec = 900): array
    {
        $now = time();
        $storageKey = rate_limit_storage_key($action, $clientIp);
        $hits = rate_limit_load_hits($storageKey, $action, $clientIp, $windowSec, $now);

        $hits[] = $now;
        rate_limit_store_hits($storageKey, $action, $clientIp, $hits, $windowSec);

        $blocked = count($hits) > $maxHits;
        $retryAfter = $blocked ? max(1, $windowSec - ($now - $hits[0])) : 0;

        if ($blocked) {
            require_once __DIR__ . '/ip_ban_helper.php';
            ip_ban_auto_maybe_from_rate($clientIp, $action);
        }

        return [
            'blocked' => $blocked,
            'hits' => count($hits),
            'retry_after' => $retryAfter,
        ];
    }
}

if (!function_exists('rate_limit_reset')) {
    function rate_limit_reset(string $action, string $clientIp): void
    {
        $storageKey = rate_limit_storage_key($action, $clientIp);
        cache_delete($storageKey);

        $file = rate_limit_file_path($action, $clientIp);
        if (is_file($file)) {
            @unlink($file);
        }
    }
}
