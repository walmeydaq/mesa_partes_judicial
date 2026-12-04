<?php
declare(strict_types=1);

function admin_path(): string
{
    return dirname(__DIR__);
}

function admin_doc_root(): string
{
    return dirname(admin_path());
}

/**
 * Resuelve ruta de asset del panel admin a URL pública absoluta.
 *
 * @return array{file: ?string, url: string}
 */
function admin_asset_resolve(string $archivo): array
{
    $archivo = trim(str_replace('\\', '/', $archivo));
    if ($archivo === '' || preg_match('#^https?://#i', $archivo) || str_starts_with($archivo, '//')) {
        return ['file' => null, 'url' => $archivo];
    }

    if (str_starts_with($archivo, '/')) {
        $file = admin_doc_root() . str_replace('/', DIRECTORY_SEPARATOR, $archivo);
        return ['file' => is_file($file) ? $file : null, 'url' => $archivo];
    }

    $adminRoot = admin_path();
    $docRoot = admin_doc_root();
    $candidates = [];

    $candidates[] = __DIR__ . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $archivo);

    if (!empty($_SERVER['SCRIPT_FILENAME'])) {
        $candidates[] = dirname($_SERVER['SCRIPT_FILENAME']) . DIRECTORY_SEPARATOR
            . str_replace('/', DIRECTORY_SEPARATOR, ltrim($archivo, '/'));
    }

    $candidates[] = $adminRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, ltrim($archivo, '/'));

    foreach ($candidates as $candidate) {
        $resolved = realpath($candidate);
        if ($resolved === false || !is_file($resolved)) {
            continue;
        }
        $resolvedNorm = str_replace('\\', '/', $resolved);
        $adminNorm = str_replace('\\', '/', $adminRoot);
        $docNorm = str_replace('\\', '/', $docRoot);

        if (str_starts_with($resolvedNorm, $adminNorm)) {
            $rel = ltrim(substr($resolvedNorm, strlen($adminNorm)), '/');
            return ['file' => $resolved, 'url' => '/admin/' . $rel];
        }
        if (str_starts_with($resolvedNorm, $docNorm)) {
            $rel = ltrim(substr($resolvedNorm, strlen($docNorm)), '/');
            return ['file' => $resolved, 'url' => '/' . $rel];
        }
    }

    $fallback = ltrim(preg_replace('#^(\.\./)+#', '', $archivo) ?? $archivo, '/');
    if (str_starts_with($fallback, 'themes/') || str_starts_with($fallback, 'img/')) {
        return ['file' => null, 'url' => '/' . $fallback];
    }

    return ['file' => null, 'url' => '/admin/' . $fallback];
}

function admin_module_base_url(): string
{
    $scriptFile = (string) ($_SERVER['SCRIPT_FILENAME'] ?? '');
    if ($scriptFile === '') {
        return '/admin/';
    }

    $adminRoot = str_replace('\\', '/', admin_path());
    $scriptNorm = str_replace('\\', '/', $scriptFile);
    if (!str_starts_with($scriptNorm, $adminRoot)) {
        return '/admin/';
    }

    $relDir = trim(str_replace('\\', '/', dirname(substr($scriptNorm, strlen($adminRoot)))), '/');
    if ($relDir === '' || $relDir === '.') {
        return '/admin/';
    }

    return '/admin/' . $relDir . '/';
}

function admin_url(string $path = ''): string
{
    $path = trim(str_replace('\\', '/', $path), '/');
    if ($path === '') {
        return '/admin';
    }
    return '/admin/' . $path;
}

if (!function_exists('autoVer')) {
    function autoVer(string $archivo): string
    {
        if (preg_match('#^https?://#i', $archivo) || str_starts_with($archivo, '//')) {
            return $archivo;
        }

        $resolved = admin_asset_resolve($archivo);
        $url = $resolved['url'];
        $sep = str_contains($url, '?') ? '&' : '?';

        if ($resolved['file'] !== null && is_file($resolved['file'])) {
            return $url . $sep . 'v=' . filemtime($resolved['file']);
        }

        return $url . $sep . 'v=' . time();
    }
}
