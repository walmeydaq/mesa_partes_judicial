<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../includes/api_bootstrap.php';
admin_api_bootstrap(['auth' => 'admin', 'csrf' => true]);

require_once __DIR__ . '/../../../../includes/cache_helper.php';
require_once __DIR__ . '/../../../includes/pagination_helper.php';
require_once __DIR__ . '/../../../../includes/monitor_web_helper.php';
require_once __DIR__ . '/../../../../includes/ip_ban_helper.php';

/** @var PDO $pdo */
$pdo = $GLOBALS['pdo'];

date_default_timezone_set('America/Lima');

const MONITOR_WEB_CACHE_TTL = 300;

/**
 * @param callable():array<string,mixed> $callback
 * @return array<string,mixed>
 */
function monitor_web_cached_payload(string $action, bool $refresh, callable $callback): array
{
    $key = 'monitor_web:' . $action;
    if ($refresh) {
        cache_delete($key);
    }

    /** @var array<string,mixed> $data */
    $data = cache_remember($key, MONITOR_WEB_CACHE_TTL, $callback);
    $data['cached'] = !$refresh;
    $data['cache_ttl'] = MONITOR_WEB_CACHE_TTL;

    return $data;
}

try {
    $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    $action = (string) ($_POST['action'] ?? $_GET['action'] ?? 'todo');
    $refresh = isset($_GET['refresh']) && (string) $_GET['refresh'] === '1';

    if ($action === 'limpiar_cache') {
        if ($method !== 'POST') {
            http_response_code(405);
            echo json_encode(['ok' => false, 'msg' => 'Método no permitido'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $result = cache_flush_all();
        $msg = 'Caché limpiada: ' . (int) $result['files_deleted'] . ' archivo(s)';
        if (!empty($result['memcached_available'])) {
            $msg .= ', ' . (int) $result['memcached_deleted'] . ' clave(s) Memcached';
        }
        $msg .= '.';
        echo json_encode([
            'ok' => true,
            'msg' => $msg,
            'data' => $result,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'listar_bans') {
        $rows = ip_ban_list_active(100, 0);
        echo json_encode([
            'ok' => true,
            'data' => $rows,
            'total' => ip_ban_count_active(),
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'listar_eventos') {
        $ip = trim((string) ($_GET['ip'] ?? ''));
        $limit = max(1, min(100, (int) ($_GET['limit'] ?? 50)));
        $rows = ip_ban_list_eventos($ip !== '' ? $ip : null, $limit, 0);
        echo json_encode(['ok' => true, 'data' => $rows], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'banear_ip') {
        if ($method !== 'POST') {
            http_response_code(405);
            echo json_encode(['ok' => false, 'msg' => 'Método no permitido'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $ip = trim((string) ($_POST['ip'] ?? ''));
        $motivo = trim((string) ($_POST['motivo'] ?? ''));
        $duracion = trim((string) ($_POST['duracion'] ?? 'indefinido'));
        $expira = null;
        $map = [
            '6h' => '+6 hours',
            '24h' => '+24 hours',
            '7d' => '+7 days',
        ];
        if (isset($map[$duracion])) {
            $expira = (new DateTimeImmutable('now', new DateTimeZone('America/Lima')))
                ->modify($map[$duracion]);
        }
        $creadoPor = isset($_SESSION['usuario']['id']) ? (int) $_SESSION['usuario']['id'] : null;
        $result = ip_ban_add($ip, $motivo !== '' ? $motivo : 'Ban manual desde Monitor Web', 'manual', $expira, $creadoPor);
        cache_delete('monitor_web:todo');
        cache_delete('monitor_web:resumen');
        echo json_encode($result, JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'desbanear_ip') {
        if ($method !== 'POST') {
            http_response_code(405);
            echo json_encode(['ok' => false, 'msg' => 'Método no permitido'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $ip = trim((string) ($_POST['ip'] ?? ''));
        $result = ip_ban_remove($ip, 'Desbaneo manual desde Monitor Web');
        cache_delete('monitor_web:todo');
        cache_delete('monitor_web:resumen');
        echo json_encode($result, JSON_UNESCAPED_UNICODE);
        exit;
    }

    switch ($action) {
        case 'resumen':
            $payload = monitor_web_cached_payload('resumen', $refresh, static function () use ($pdo): array {
                $projectRoot = monitor_web_project_root();
                $dbTotals = monitor_web_database_totals($pdo);
                $directories = monitor_web_scan_directories($projectRoot);
                $sistema = monitor_web_sistema_checks($projectRoot);
                $resumen = monitor_web_build_resumen($pdo, $projectRoot, $dbTotals, $directories, $sistema);
                return ['ok' => true, 'data' => $resumen, 'scanned_at' => $resumen['scanned_at']];
            });
            echo json_encode($payload, JSON_UNESCAPED_UNICODE);
            break;

        case 'tablas':
            $page = max(1, (int) ($_GET['page'] ?? 1));
            $perPage = admin_pagination_allowed_per_page(
                isset($_GET['per_page']) ? (int) $_GET['per_page'] : null
            );
            $q = trim((string) ($_GET['q'] ?? ''));

            $tablesList = monitor_web_cached_payload('tables_list', $refresh, static function () use ($pdo): array {
                return ['tables' => monitor_web_fetch_tables($pdo)];
            });
            $tables = $tablesList['tables'] ?? [];

            if ($q !== '') {
                $qLower = mb_strtolower($q, 'UTF-8');
                $tables = array_values(array_filter($tables, static function (array $row) use ($qLower): bool {
                    return str_contains(mb_strtolower((string) ($row['table_name'] ?? ''), 'UTF-8'), $qLower);
                }));
            }

            $total = count($tables);
            $meta = admin_pagination_meta($page, $perPage, $total);
            $slice = array_slice($tables, $meta['offset'], $meta['per_page']);

            echo json_encode([
                'ok' => true,
                'data' => $slice,
                'pagination' => $meta,
                'scanned_at' => date('Y-m-d H:i:s'),
                'cached' => !$refresh,
                'cache_ttl' => MONITOR_WEB_CACHE_TTL,
                'nota_rows' => 'TABLE_ROWS es aproximado en InnoDB.',
            ], JSON_UNESCAPED_UNICODE);
            break;

        case 'carpetas':
            $payload = monitor_web_cached_payload('carpetas', $refresh, static function (): array {
                $directories = monitor_web_scan_directories(monitor_web_project_root());
                return ['ok' => true, 'data' => $directories, 'scanned_at' => date('Y-m-d H:i:s')];
            });
            echo json_encode($payload, JSON_UNESCAPED_UNICODE);
            break;

        case 'sistema':
            $payload = monitor_web_cached_payload('sistema', $refresh, static function (): array {
                $sistema = monitor_web_sistema_checks(monitor_web_project_root());
                return ['ok' => true, 'data' => $sistema, 'scanned_at' => date('Y-m-d H:i:s')];
            });
            echo json_encode($payload, JSON_UNESCAPED_UNICODE);
            break;

        case 'criticos':
            $payload = monitor_web_cached_payload('criticos', $refresh, static function () use ($pdo): array {
                $projectRoot = monitor_web_project_root();
                $tables = monitor_web_fetch_tables($pdo);
                $directories = monitor_web_scan_directories($projectRoot);
                $sistema = monitor_web_sistema_checks($projectRoot);
                $criticos = monitor_web_build_criticos($tables, $directories, $sistema);
                return ['ok' => true, 'data' => $criticos, 'scanned_at' => date('Y-m-d H:i:s')];
            });
            echo json_encode($payload, JSON_UNESCAPED_UNICODE);
            break;

        case 'todo':
        default:
            $payload = monitor_web_cached_payload('todo', $refresh, static function () use ($pdo): array {
                $all = monitor_web_collect_all($pdo);
                return array_merge(['ok' => true], $all);
            });
            echo json_encode($payload, JSON_UNESCAPED_UNICODE);
            break;
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Error al obtener datos del monitor'], JSON_UNESCAPED_UNICODE);
}
