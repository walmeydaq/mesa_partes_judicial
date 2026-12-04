<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/timezone.php';

/**
 * Helpers de seguridad compartidos (CSRF, sesión, errores JSON).
 */

function security_is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443);
}

function security_session_start(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        $secure = security_is_https();
        if (PHP_VERSION_ID >= 70300) {
            session_set_cookie_params([
                'lifetime' => 0,
                'path'     => '/',
                'domain'   => '',
                'secure'   => $secure,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        } else {
            session_set_cookie_params(0, '/; samesite=Lax', '', $secure, true);
        }

        session_start();
    }

    security_csrf_token();

    require_once __DIR__ . '/ip_ban_helper.php';
    ip_ban_enforce();
}

function security_csrf_token(): string
{
    if (session_status() === PHP_SESSION_NONE) {
        security_session_start();
    }
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['csrf_token'];
}

function security_csrf_rotate(): string
{
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    return (string) $_SESSION['csrf_token'];
}

function security_csrf_validate(?string $tokenPost = null): bool
{
    if (session_status() === PHP_SESSION_NONE) {
        return false;
    }
    if ($tokenPost === null) {
        $tokenPost = (string) ($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    }
    $tokenSession = (string) ($_SESSION['csrf_token'] ?? '');
    if ($tokenPost === '' || $tokenSession === '') {
        return false;
    }
    return hash_equals($tokenSession, $tokenPost);
}

/**
 * Exige CSRF válido en peticiones POST (o method override POST).
 *
 * @param callable|null $onFail function(string $msg): void
 */
function security_require_csrf_post(?callable $onFail = null): void
{
    $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    if ($method !== 'POST') {
        return;
    }
    if (security_csrf_validate()) {
        return;
    }
    $msg = 'Error de seguridad: token CSRF inválido o sesión expirada.';
    if ($onFail !== null) {
        $onFail($msg);
        return;
    }
    if (!headers_sent()) {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
    }
    echo json_encode(['ok' => false, 'msg' => $msg], JSON_UNESCAPED_UNICODE);
    exit;
}

function security_is_production(): bool
{
    $env = strtolower(trim((string) (getenv('APP_ENV') ?: '')));
    if ($env === 'production' || $env === 'prod') {
        return true;
    }
    $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    return $host !== '' && $host !== 'localhost' && !str_starts_with($host, '127.0.0.1');
}

function security_safe_exception_message(Throwable $e, string $fallback = 'Error interno del servidor.'): string
{
    if (security_is_production()) {
        error_log($e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
        return $fallback;
    }
    return $e->getMessage();
}

function security_json_error(Throwable $e, int $code = 500, string $fallback = 'Error interno del servidor.'): void
{
    if (!headers_sent()) {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
    }
    echo json_encode([
        'ok'  => false,
        'msg' => security_safe_exception_message($e, $fallback),
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

function security_send_headers(bool $isAdmin = false): void
{
    if (headers_sent()) {
        return;
    }

    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(self), microphone=(), camera=()');

    if (security_is_https()) {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }

    $csp = [
        "default-src 'self'",
        "base-uri 'self'",
        "form-action 'self' https://www.mercadopago.com https://www.mercadopago.com.pe https://www.mercadopago.com.ar",
        "frame-ancestors 'self'",
        "object-src 'none'",
        "script-src-attr 'none'",
        "script-src 'self' 'unsafe-inline' https://cdnjs.cloudflare.com https://cdn.jsdelivr.net https://code.jquery.com https://maps.googleapis.com https://js.culqi.com https://checkout.culqi.com https://3ds.culqi.com https://sdk.mercadopago.com https://www.mercadopago.com https://www.mercadopago.com.pe https://apis.google.com https://connect.facebook.net",
        "style-src 'self' 'unsafe-inline' https://cdnjs.cloudflare.com https://cdn.jsdelivr.net https://fonts.googleapis.com",
        "font-src 'self' https://cdnjs.cloudflare.com https://fonts.gstatic.com data:",
        "img-src 'self' data: blob: https:",
        "connect-src 'self' https://api.culqi.com https://api.mercadopago.com https://www.mercadopago.com https://www.mercadopago.com.pe https://maps.googleapis.com https://graph.facebook.com https://oauth2.googleapis.com https://*.tile.openstreetmap.org https://tile.openstreetmap.org",
        "frame-src 'self' https://js.culqi.com https://checkout.culqi.com https://3ds.culqi.com https://www.mercadopago.com https://www.mercadopago.com.pe https://www.mercadopago.com.ar https://www.mercadolibre.com https://accounts.google.com https://www.facebook.com https://www.google.com https://maps.google.com https://www.youtube.com https://youtube.com https://www.youtube-nocookie.com",
        "worker-src 'self'",
        "manifest-src 'self'",
    ];

    if (security_is_https()) {
        $csp[] = 'upgrade-insecure-requests';
    }

    if ($isAdmin) {
        header('Cache-Control: no-store, no-cache, must-revalidate, private');
        header('Pragma: no-cache');
    }

    header('Content-Security-Policy: ' . implode('; ', $csp));
}

function security_regenerate_session_on_login(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        security_session_start();
    }
    session_regenerate_id(true);
}

/** @return bool true si la petición está permitida */
function security_rate_limit(string $key, int $maxRequests = 30, int $windowSeconds = 60): bool
{
    if (session_status() === PHP_SESSION_NONE) {
        security_session_start();
    }
    if (!isset($_SESSION['_rate_limit']) || !is_array($_SESSION['_rate_limit'])) {
        $_SESSION['_rate_limit'] = [];
    }
    $now = time();
    $entry = $_SESSION['_rate_limit'][$key] ?? ['count' => 0, 'start' => $now];
    if ($now - (int) $entry['start'] > $windowSeconds) {
        $entry = ['count' => 0, 'start' => $now];
    }
    $entry['count'] = (int) $entry['count'] + 1;
    $_SESSION['_rate_limit'][$key] = $entry;
    return $entry['count'] <= $maxRequests;
}

/**
 * Rate limit por IP (archivo en core/cache/rl/), independiente de la sesión/cookies.
 * @return bool true si la petición está permitida
 */
function security_rate_limit_ip(string $bucket, int $maxRequests = 20, int $windowSeconds = 900): bool
{
    require_once __DIR__ . '/client_ip.php';
    $ip = client_ip();
    $dir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'core' . DIRECTORY_SEPARATOR . 'cache' . DIRECTORY_SEPARATOR . 'rl';
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    $safeBucket = preg_replace('/[^a-zA-Z0-9_-]/', '_', $bucket) ?: 'bucket';
    $file = $dir . DIRECTORY_SEPARATOR . $safeBucket . '_' . hash('sha256', $ip) . '.json';
    $now = time();
    $entry = ['count' => 0, 'start' => $now];
    if (is_file($file)) {
        $raw = @file_get_contents($file);
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        if (is_array($decoded) && isset($decoded['count'], $decoded['start'])) {
            $entry = [
                'count' => (int) $decoded['count'],
                'start' => (int) $decoded['start'],
            ];
        }
    }
    if ($now - (int) $entry['start'] > $windowSeconds) {
        $entry = ['count' => 0, 'start' => $now];
    }
    $entry['count'] = (int) $entry['count'] + 1;
    @file_put_contents($file, json_encode($entry), LOCK_EX);

    $allowed = $entry['count'] <= $maxRequests;
    if (!$allowed) {
        require_once __DIR__ . '/ip_ban_helper.php';
        ip_ban_auto_maybe_from_rate($ip, $safeBucket);
    }

    return $allowed;
}

/** Ruta del contador de fallos de login por IP (independiente de cookies). */
function security_login_fail_file(string $bucket): string
{
    require_once __DIR__ . '/client_ip.php';
    $ip = client_ip();
    $dir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'core' . DIRECTORY_SEPARATOR . 'cache' . DIRECTORY_SEPARATOR . 'rl';
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    $safeBucket = preg_replace('/[^a-zA-Z0-9_-]/', '_', $bucket) ?: 'login_fail';
    return $dir . DIRECTORY_SEPARATOR . $safeBucket . '_' . hash('sha256', $ip) . '.json';
}

/**
 * Lee el contador de fallos de login por IP (ventana fija).
 */
function security_login_fail_count(string $bucket, int $windowSeconds = 900): int
{
    $file = security_login_fail_file($bucket);
    if (!is_file($file)) {
        return 0;
    }
    $raw = @file_get_contents($file);
    $decoded = is_string($raw) ? json_decode($raw, true) : null;
    if (!is_array($decoded) || !isset($decoded['count'], $decoded['start'])) {
        return 0;
    }
    if (time() - (int) $decoded['start'] > $windowSeconds) {
        return 0;
    }
    return max(0, (int) $decoded['count']);
}

/**
 * Registra un intento fallido de login por IP. Devuelve el total en la ventana.
 */
function security_login_fail_record(string $bucket, int $windowSeconds = 900): int
{
    $file = security_login_fail_file($bucket);
    $now = time();
    $entry = ['count' => 0, 'start' => $now];
    if (is_file($file)) {
        $raw = @file_get_contents($file);
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        if (is_array($decoded) && isset($decoded['count'], $decoded['start'])) {
            $entry = [
                'count' => (int) $decoded['count'],
                'start' => (int) $decoded['start'],
            ];
        }
    }
    if ($now - (int) $entry['start'] > $windowSeconds) {
        $entry = ['count' => 0, 'start' => $now];
    }
    $entry['count'] = (int) $entry['count'] + 1;
    @file_put_contents($file, json_encode($entry), LOCK_EX);

    return $entry['count'];
}

/** Limpia el contador de fallos de login por IP (tras login OK). */
function security_login_fail_reset(string $bucket): void
{
    $file = security_login_fail_file($bucket);
    if (is_file($file)) {
        @unlink($file);
    }
}

/**
 * Captcha obligatorio si la sesión o la IP alcanzan el umbral de fallos.
 */
function security_login_requires_captcha(
    string $bucket,
    int $sessionAttempts,
    int $threshold = 3,
    int $windowSeconds = 900
): bool {
    $threshold = max(1, $threshold);
    if ($sessionAttempts >= $threshold) {
        return true;
    }
    return security_login_fail_count($bucket, $windowSeconds) >= $threshold;
}

/**
 * Mitigación XSS→admin: exige Origin/Referer del mismo host en POST admin.
 * No sustituye CSRF; refuerza mutaciones del panel.
 */
function security_require_same_origin_post(): void
{
    if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
        return;
    }
    $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    if ($host === '') {
        return;
    }
    $ok = false;
    $origin = trim((string) ($_SERVER['HTTP_ORIGIN'] ?? ''));
    if ($origin !== '') {
        $oh = parse_url($origin, PHP_URL_HOST);
        if (is_string($oh) && strtolower($oh) === explode(':', $host)[0]) {
            $ok = true;
        }
    }
    if (!$ok) {
        $referer = trim((string) ($_SERVER['HTTP_REFERER'] ?? ''));
        if ($referer !== '') {
            $rh = parse_url($referer, PHP_URL_HOST);
            if (is_string($rh) && strtolower($rh) === explode(':', $host)[0]) {
                $ok = true;
            }
        }
    }
    // Sin Origin/Referer (algunos clientes): no bloquear; CSRF sigue siendo la defensa principal.
    if ($origin === '' && trim((string) ($_SERVER['HTTP_REFERER'] ?? '')) === '') {
        return;
    }
    if ($ok) {
        return;
    }
    if (!headers_sent()) {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
    }
    echo json_encode(['ok' => false, 'msg' => 'Origen de la petición no permitido.'], JSON_UNESCAPED_UNICODE);
    exit;
}

/** Exige CSRF en peticiones POST de APIs admin (mutaciones). */
function security_admin_require_csrf_mutation(): void
{
    if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
        return;
    }
    security_require_same_origin_post();
    security_require_csrf_post(function (string $msg): void {
        if (!headers_sent()) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
        }
        echo json_encode(['ok' => false, 'msg' => $msg], JSON_UNESCAPED_UNICODE);
        exit;
    });
}
