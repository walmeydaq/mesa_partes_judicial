<?php
declare(strict_types=1);

/**
 * Baneo de IP: consulta cacheada, enforce, CRUD y auto-baneo.
 */

require_once __DIR__ . '/client_ip.php';
require_once __DIR__ . '/cache_helper.php';

const IP_BAN_CACHE_TTL = 60;
const IP_BAN_LOGIN_FAIL_THRESHOLD = 20;
const IP_BAN_LOGIN_FAIL_WINDOW = 900;
const IP_BAN_LOGIN_BAN_HOURS = 24;
const IP_BAN_RATE_BLOCK_THRESHOLD = 8;
const IP_BAN_RATE_BLOCK_WINDOW = 3600;
const IP_BAN_RATE_BAN_HOURS = 6;
const IP_BAN_EVENT_THROTTLE_SEC = 60;

if (!function_exists('ip_ban_pdo')) {
    function ip_ban_pdo(): ?PDO
    {
        if (isset($GLOBALS['pdo']) && $GLOBALS['pdo'] instanceof PDO) {
            return $GLOBALS['pdo'];
        }
        static $tried = false;
        if ($tried) {
            return null;
        }
        $tried = true;
        $dbFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'core' . DIRECTORY_SEPARATOR . 'db.php';
        if (!is_file($dbFile)) {
            return null;
        }
        try {
            require_once $dbFile;
            if (isset($pdo) && $pdo instanceof PDO) {
                $GLOBALS['pdo'] = $pdo;
                return $pdo;
            }
        } catch (Throwable $e) {
            error_log('ip_ban_pdo: ' . $e->getMessage());
        }
        return isset($GLOBALS['pdo']) && $GLOBALS['pdo'] instanceof PDO ? $GLOBALS['pdo'] : null;
    }
}

if (!function_exists('ip_ban_normalize_ip')) {
    function ip_ban_normalize_ip(string $ip): string
    {
        $ip = trim($ip);
        if ($ip === '' || filter_var($ip, FILTER_VALIDATE_IP) === false) {
            return '';
        }
        return $ip;
    }
}

if (!function_exists('ip_ban_is_localhost')) {
    function ip_ban_is_localhost(string $ip): bool
    {
        return $ip === '127.0.0.1' || $ip === '::1' || $ip === '0.0.0.0';
    }
}

if (!function_exists('ip_ban_request_path')) {
    function ip_ban_request_path(): string
    {
        $uri = (string) ($_SERVER['REQUEST_URI'] ?? '');
        $path = parse_url($uri, PHP_URL_PATH);
        $path = is_string($path) ? $path : $uri;
        return mb_substr($path, 0, 255);
    }
}

if (!function_exists('ip_ban_is_admin_path')) {
    function ip_ban_is_admin_path(): bool
    {
        $path = ip_ban_request_path();
        $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        return str_starts_with($path, '/admin') || str_contains($script, '/admin/');
    }
}

if (!function_exists('ip_ban_is_blocked_page')) {
    function ip_ban_is_blocked_page(): bool
    {
        if (defined('IP_BAN_RENDERING') && IP_BAN_RENDERING) {
            return true;
        }
        $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        $path = ip_ban_request_path();
        return str_ends_with($script, '/acceso_bloqueado.php')
            || $path === '/acceso_bloqueado'
            || $path === '/acceso_bloqueado/';
    }
}

if (!function_exists('ip_ban_cache_key_ip')) {
    function ip_ban_cache_key_ip(string $ip): string
    {
        return 'ip_ban:ip:' . hash('sha256', $ip);
    }
}

if (!function_exists('ip_ban_invalidate_cache')) {
    function ip_ban_invalidate_cache(?string $ip = null): void
    {
        cache_delete('ip_ban:has_active');
        if ($ip !== null && $ip !== '') {
            cache_delete(ip_ban_cache_key_ip($ip));
        }
    }
}

if (!function_exists('ip_ban_has_active')) {
    function ip_ban_has_active(): bool
    {
        $pdo = ip_ban_pdo();
        if ($pdo === null) {
            return false;
        }

        try {
            /** @var mixed $flag */
            $flag = cache_remember('ip_ban:has_active', IP_BAN_CACHE_TTL, static function () use ($pdo): bool {
                $st = $pdo->query(
                    "SELECT 1 FROM ip_ban
                      WHERE activo = 1
                        AND (expira_at IS NULL OR expira_at > NOW())
                      LIMIT 1"
                );
                return (bool) $st->fetchColumn();
            });
            return (bool) $flag;
        } catch (Throwable $e) {
            error_log('ip_ban_has_active: ' . $e->getMessage());
            return false;
        }
    }
}

if (!function_exists('ip_ban_is_blocked')) {
    function ip_ban_is_blocked(string $ip): bool
    {
        $ip = ip_ban_normalize_ip($ip);
        if ($ip === '' || ip_ban_is_localhost($ip)) {
            return false;
        }
        if (!ip_ban_has_active()) {
            return false;
        }

        $pdo = ip_ban_pdo();
        if ($pdo === null) {
            return false;
        }

        try {
            /** @var mixed $blocked */
            $blocked = cache_remember(ip_ban_cache_key_ip($ip), IP_BAN_CACHE_TTL, static function () use ($pdo, $ip): bool {
                $st = $pdo->prepare(
                    "SELECT 1 FROM ip_ban
                      WHERE ip = ?
                        AND activo = 1
                        AND (expira_at IS NULL OR expira_at > NOW())
                      LIMIT 1"
                );
                $st->execute([$ip]);
                return (bool) $st->fetchColumn();
            });
            return (bool) $blocked;
        } catch (Throwable $e) {
            error_log('ip_ban_is_blocked: ' . $e->getMessage());
            return false;
        }
    }
}

if (!function_exists('ip_ban_wants_json')) {
    function ip_ban_wants_json(): bool
    {
        $uri = ip_ban_request_path();
        $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        if (str_contains($uri, '/models/') || str_contains($script, '/models/')) {
            return true;
        }
        $accept = strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? ''));
        if (str_contains($accept, 'application/json') && !str_contains($accept, 'text/html')) {
            return true;
        }
        $xhr = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? ''));
        return $xhr === 'xmlhttprequest';
    }
}

if (!function_exists('ip_ban_enforce')) {
    function ip_ban_enforce(): void
    {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;

        if (ip_ban_is_admin_path() || ip_ban_is_blocked_page()) {
            return;
        }

        $ip = client_ip();
        if (!ip_ban_is_blocked($ip)) {
            return;
        }

        if (!headers_sent()) {
            http_response_code(403);
        }

        if (ip_ban_wants_json()) {
            if (!headers_sent()) {
                header('Content-Type: application/json; charset=utf-8');
            }
            echo json_encode([
                'ok' => false,
                'blocked' => true,
                'msg' => 'Acceso bloqueado por seguridad.',
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $page = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'acceso_bloqueado.php';
        if (is_file($page)) {
            if (!defined('IP_BAN_RENDERING')) {
                define('IP_BAN_RENDERING', true);
            }
            require $page;
        } else {
            echo 'Acceso bloqueado por seguridad.';
        }
        exit;
    }
}

if (!function_exists('ip_ban_log_evento')) {
    function ip_ban_log_evento(string $ip, string $tipo, ?string $detalle = null, ?string $ruta = null): void
    {
        $ip = ip_ban_normalize_ip($ip);
        if ($ip === '') {
            return;
        }
        $tipo = preg_replace('/[^a-z0-9_]/', '', strtolower($tipo)) ?: 'evento';
        $detalle = $detalle !== null ? mb_substr(trim($detalle), 0, 500) : null;
        $ruta = $ruta !== null ? mb_substr($ruta, 0, 255) : ip_ban_request_path();

        $pdo = ip_ban_pdo();
        if ($pdo === null) {
            return;
        }
        try {
            $st = $pdo->prepare(
                'INSERT INTO ip_ban_evento (ip, tipo, detalle, ruta, creado_at)
                 VALUES (?, ?, ?, ?, NOW())'
            );
            $st->execute([$ip, $tipo, $detalle, $ruta]);
        } catch (Throwable $e) {
            error_log('ip_ban_log_evento: ' . $e->getMessage());
        }
    }
}

if (!function_exists('ip_ban_log_evento_throttled')) {
    function ip_ban_log_evento_throttled(string $ip, string $tipo, ?string $detalle = null, ?string $ruta = null): void
    {
        $ip = ip_ban_normalize_ip($ip);
        if ($ip === '') {
            return;
        }
        $key = 'ip_ban:evt_throttle:' . hash('sha256', $ip . '|' . $tipo . '|' . ($detalle ?? ''));
        if (cache_get($key) !== null) {
            return;
        }
        cache_set($key, 1, IP_BAN_EVENT_THROTTLE_SEC);
        ip_ban_log_evento($ip, $tipo, $detalle, $ruta);
    }
}

if (!function_exists('ip_ban_add')) {
    /**
     * @return array{ok:bool,msg:string,id?:int}
     */
    function ip_ban_add(
        string $ip,
        string $motivo,
        string $origen = 'manual',
        ?DateTimeInterface $expiraAt = null,
        ?int $creadoPor = null
    ): array {
        $ip = ip_ban_normalize_ip($ip);
        if ($ip === '') {
            return ['ok' => false, 'msg' => 'IP inválida.'];
        }
        if (ip_ban_is_localhost($ip)) {
            return ['ok' => false, 'msg' => 'No se puede banear localhost.'];
        }
        $motivo = mb_substr(trim($motivo), 0, 500);
        if ($motivo === '') {
            $motivo = 'Bloqueo de seguridad';
        }
        $allowedOrigen = ['manual', 'auto_login', 'auto_rate', 'auto_abuso'];
        if (!in_array($origen, $allowedOrigen, true)) {
            $origen = 'manual';
        }

        $pdo = ip_ban_pdo();
        if ($pdo === null) {
            return ['ok' => false, 'msg' => 'Sin conexión a base de datos.'];
        }

        try {
            $pdo->beginTransaction();
            $pdo->prepare(
                'UPDATE ip_ban SET activo = 0, actualizado_at = NOW()
                  WHERE ip = ? AND activo = 1'
            )->execute([$ip]);

            $expiraSql = $expiraAt !== null ? $expiraAt->format('Y-m-d H:i:s') : null;
            $st = $pdo->prepare(
                'INSERT INTO ip_ban (ip, motivo, origen, activo, expira_at, creado_por, creado_at)
                 VALUES (?, ?, ?, 1, ?, ?, NOW())'
            );
            $st->execute([$ip, $motivo, $origen, $expiraSql, $creadoPor]);
            $id = (int) $pdo->lastInsertId();
            $pdo->commit();

            ip_ban_invalidate_cache($ip);
            ip_ban_log_evento($ip, 'ban', $origen . ': ' . $motivo);

            return ['ok' => true, 'msg' => 'IP bloqueada.', 'id' => $id];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('ip_ban_add: ' . $e->getMessage());
            return ['ok' => false, 'msg' => 'No se pudo registrar el ban.'];
        }
    }
}

if (!function_exists('ip_ban_remove')) {
    /**
     * @return array{ok:bool,msg:string}
     */
    function ip_ban_remove(string $ip, ?string $motivo = null): array
    {
        $ip = ip_ban_normalize_ip($ip);
        if ($ip === '') {
            return ['ok' => false, 'msg' => 'IP inválida.'];
        }
        $pdo = ip_ban_pdo();
        if ($pdo === null) {
            return ['ok' => false, 'msg' => 'Sin conexión a base de datos.'];
        }
        try {
            $st = $pdo->prepare(
                'UPDATE ip_ban SET activo = 0, actualizado_at = NOW()
                  WHERE ip = ? AND activo = 1'
            );
            $st->execute([$ip]);
            $n = $st->rowCount();
            ip_ban_invalidate_cache($ip);
            if ($n > 0) {
                ip_ban_log_evento($ip, 'unban', $motivo ?? 'Desbaneo');
            }
            return [
                'ok' => true,
                'msg' => $n > 0 ? 'IP desbloqueada.' : 'La IP no tenía ban activo.',
            ];
        } catch (Throwable $e) {
            error_log('ip_ban_remove: ' . $e->getMessage());
            return ['ok' => false, 'msg' => 'No se pudo desbanear.'];
        }
    }
}

if (!function_exists('ip_ban_count_eventos')) {
    function ip_ban_count_eventos(string $ip, string $tipo, int $windowSeconds): int
    {
        $ip = ip_ban_normalize_ip($ip);
        if ($ip === '') {
            return 0;
        }
        $pdo = ip_ban_pdo();
        if ($pdo === null) {
            return 0;
        }
        try {
            $st = $pdo->prepare(
                'SELECT COUNT(*) FROM ip_ban_evento
                  WHERE ip = ? AND tipo = ?
                    AND creado_at >= DATE_SUB(NOW(), INTERVAL ? SECOND)'
            );
            $st->execute([$ip, $tipo, max(1, $windowSeconds)]);
            return (int) $st->fetchColumn();
        } catch (Throwable $e) {
            return 0;
        }
    }
}

if (!function_exists('ip_ban_auto_maybe_from_login_fail')) {
    function ip_ban_auto_maybe_from_login_fail(string $ip, int $failCount): void
    {
        $ip = ip_ban_normalize_ip($ip);
        if ($ip === '' || ip_ban_is_localhost($ip)) {
            return;
        }
        ip_ban_log_evento_throttled($ip, 'login_fail', 'fallos=' . $failCount);
        if ($failCount < IP_BAN_LOGIN_FAIL_THRESHOLD) {
            return;
        }
        if (ip_ban_is_blocked($ip)) {
            return;
        }
        $expira = (new DateTimeImmutable('now', new DateTimeZone('America/Lima')))
            ->modify('+' . IP_BAN_LOGIN_BAN_HOURS . ' hours');
        ip_ban_add(
            $ip,
            'Auto-baneo: ' . $failCount . ' fallos de login en ' . (IP_BAN_LOGIN_FAIL_WINDOW / 60) . ' min',
            'auto_login',
            $expira
        );
    }
}

if (!function_exists('ip_ban_auto_maybe_from_rate')) {
    function ip_ban_auto_maybe_from_rate(string $ip, string $action): void
    {
        $ip = ip_ban_normalize_ip($ip);
        if ($ip === '' || ip_ban_is_localhost($ip)) {
            return;
        }
        $action = preg_replace('/[^A-Za-z0-9_\-]/', '', $action) ?: 'rate';
        ip_ban_log_evento_throttled($ip, 'rate_block', $action);

        $blocks = ip_ban_count_eventos($ip, 'rate_block', IP_BAN_RATE_BLOCK_WINDOW);
        if ($blocks < IP_BAN_RATE_BLOCK_THRESHOLD) {
            return;
        }
        if (ip_ban_is_blocked($ip)) {
            return;
        }
        $expira = (new DateTimeImmutable('now', new DateTimeZone('America/Lima')))
            ->modify('+' . IP_BAN_RATE_BAN_HOURS . ' hours');
        ip_ban_add(
            $ip,
            'Auto-baneo: ' . $blocks . ' bloqueos de rate-limit en 1 h (último: ' . $action . ')',
            'auto_rate',
            $expira
        );
    }
}

if (!function_exists('ip_ban_list_active')) {
    /**
     * @return list<array<string,mixed>>
     */
    function ip_ban_list_active(int $limit = 100, int $offset = 0): array
    {
        $pdo = ip_ban_pdo();
        if ($pdo === null) {
            return [];
        }
        $limit = max(1, min(200, $limit));
        $offset = max(0, $offset);
        $st = $pdo->prepare(
            "SELECT id, ip, motivo, origen, activo, expira_at, creado_por, creado_at, actualizado_at
               FROM ip_ban
              WHERE activo = 1
                AND (expira_at IS NULL OR expira_at > NOW())
              ORDER BY creado_at DESC
              LIMIT {$limit} OFFSET {$offset}"
        );
        $st->execute();
        /** @var list<array<string,mixed>> $rows */
        $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
        return $rows;
    }
}

if (!function_exists('ip_ban_count_active')) {
    function ip_ban_count_active(): int
    {
        $pdo = ip_ban_pdo();
        if ($pdo === null) {
            return 0;
        }
        try {
            $st = $pdo->query(
                "SELECT COUNT(*) FROM ip_ban
                  WHERE activo = 1
                    AND (expira_at IS NULL OR expira_at > NOW())"
            );
            return (int) $st->fetchColumn();
        } catch (Throwable $e) {
            return 0;
        }
    }
}

if (!function_exists('ip_ban_list_eventos')) {
    /**
     * @return list<array<string,mixed>>
     */
    function ip_ban_list_eventos(?string $ip = null, int $limit = 50, int $offset = 0): array
    {
        $pdo = ip_ban_pdo();
        if ($pdo === null) {
            return [];
        }
        $limit = max(1, min(200, $limit));
        $offset = max(0, $offset);
        if ($ip !== null && $ip !== '') {
            $ip = ip_ban_normalize_ip($ip);
            if ($ip === '') {
                return [];
            }
            $st = $pdo->prepare(
                "SELECT id, ip, tipo, detalle, ruta, creado_at
                   FROM ip_ban_evento
                  WHERE ip = ?
                  ORDER BY creado_at DESC
                  LIMIT {$limit} OFFSET {$offset}"
            );
            $st->execute([$ip]);
        } else {
            $st = $pdo->query(
                "SELECT id, ip, tipo, detalle, ruta, creado_at
                   FROM ip_ban_evento
                  ORDER BY creado_at DESC
                  LIMIT {$limit} OFFSET {$offset}"
            );
        }
        /** @var list<array<string,mixed>> $rows */
        $rows = $st ? ($st->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
        return $rows;
    }
}
