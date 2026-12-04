<?php
declare(strict_types=1);

/**
 * Credenciales OAuth y redirect URI canónico (url_web), sin Host header.
 */
require_once __DIR__ . '/../core/env_load.php';
require_once __DIR__ . '/seo_helper.php';

/**
 * @return array{client_id: string, client_secret: string}
 */
function oauth_google_credentials(): array
{
    chincha_env_load();

    return [
        'client_id' => trim((string) (chincha_env('GOOGLE_CLIENT_ID') ?? '')),
        'client_secret' => trim((string) (chincha_env('GOOGLE_CLIENT_SECRET') ?? '')),
    ];
}

/**
 * @return array{app_id: string, app_secret: string}
 */
function oauth_facebook_credentials(): array
{
    chincha_env_load();

    return [
        'app_id' => trim((string) (chincha_env('FACEBOOK_APP_ID') ?? '')),
        'app_secret' => trim((string) (chincha_env('FACEBOOK_APP_SECRET') ?? '')),
    ];
}

/**
 * Redirect OAuth absoluto basado en configuracion.url_web (no HTTP_HOST).
 */
function oauth_canonical_redirect_uri(string $scriptPath, ?PDO $pdo = null): string
{
    if ($pdo === null) {
        global $pdo;
    }
    $cfg = ['url_web' => ''];
    if ($pdo instanceof PDO) {
        try {
            $row = $pdo->query('SELECT url_web FROM configuracion LIMIT 1')->fetch(PDO::FETCH_ASSOC);
            if (is_array($row)) {
                $cfg['url_web'] = (string) ($row['url_web'] ?? '');
            }
        } catch (Throwable $e) {
            error_log('oauth_canonical_redirect_uri: ' . $e->getMessage());
        }
    }
    $base = seo_base_url($cfg);
    if ($base === '') {
        return '';
    }

    return rtrim($base, '/') . '/' . ltrim(str_replace('\\', '/', $scriptPath), '/');
}
