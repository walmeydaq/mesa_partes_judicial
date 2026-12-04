<?php
declare(strict_types=1);

/**
 * Carga secretos desde variables de entorno del proceso o desde un archivo .env
 * fuera del webroot (por defecto: C:\xampp\sisprocu.env junto al directorio htdocs).
 *
 * Rutas candidatas (primera legible gana):
 * 1. SISPROCU_ENV_FILE (ruta absoluta)
 * 2. dirname(htdocs)/sisprocu.env  → p.ej. C:\xampp\sisprocu.env
 */

function chincha_env_candidates(): array
{
    $list = [];
    $custom = getenv('SISPROCU_ENV_FILE');
    if (is_string($custom) && $custom !== '') {
        $list[] = $custom;
    }
    // core/ → htdocs/ → xampp/
    $list[] = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'sisprocu.env';

    return $list;
}

function chincha_env_parse_file(string $path): void
{
    $raw = @file_get_contents($path);
    if ($raw === false || $raw === '') {
        return;
    }
    $lines = preg_split('/\R/', $raw) ?: [];
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }
        if (!str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);
        if ($key === '' || !preg_match('/^[A-Z][A-Z0-9_]*$/', $key)) {
            continue;
        }
        if (
            (str_starts_with($value, '"') && str_ends_with($value, '"'))
            || (str_starts_with($value, "'") && str_ends_with($value, "'"))
        ) {
            $value = substr($value, 1, -1);
        }
        $existing = getenv($key);
        if ($existing !== false && $existing !== '') {
            continue;
        }
        putenv($key . '=' . $value);
        $_ENV[$key] = $value;
        $_SERVER[$key] = $value;
    }
}

function chincha_env_load(): void
{
    static $loaded = false;
    if ($loaded) {
        return;
    }
    $loaded = true;

    foreach (chincha_env_candidates() as $file) {
        if (is_string($file) && $file !== '' && is_readable($file)) {
            chincha_env_parse_file($file);
            return;
        }
    }
}

/**
 * Lee una clave de entorno (tras chincha_env_load).
 */
function chincha_env(string $key, ?string $default = null): ?string
{
    chincha_env_load();
    $v = getenv($key);
    if ($v === false || $v === '') {
        return $default;
    }

    return $v;
}
