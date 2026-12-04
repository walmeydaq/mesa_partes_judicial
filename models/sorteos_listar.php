<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../includes/cache_helper.php';
require_once __DIR__ . '/../includes/sorteo_ticket_helper.php';
require_once __DIR__ . '/../admin/includes/pagination_helper.php';

/**
 * Misma regla que js/sorteos.js: finalizado por estado o por fecha_fin vencida.
 */
function sorteos_listar_esta_finalizado(array $s): bool
{
    if (($s['estado'] ?? '') === 'finalizado') {
        return true;
    }
    $raw = (string) ($s['fecha_fin'] ?? '');
    if ($raw === '') {
        return false;
    }
    $ts = strtotime(str_replace(' ', 'T', $raw));
    return $ts !== false && $ts <= time();
}

try {
    $tab = strtolower(trim((string) ($_GET['tab'] ?? 'all')));
    if (!in_array($tab, ['activos', 'finalizados', 'all'], true)) {
        $tab = 'all';
    }

    $paginate = isset($_GET['page']) || isset($_GET['per_page']);
    $pageReq = max(1, (int) ($_GET['page'] ?? 1));
    $perPage = $paginate
        ? admin_pagination_allowed_per_page(
            isset($_GET['per_page']) ? (int) $_GET['per_page'] : null,
            [15, 25, 50, 100]
        )
        : null;

    $all = cache_remember('sorteos_listar:v1', 60, static function () use ($pdo): array {
        $sql = "SELECT * FROM sorteos
                WHERE estado IN ('activo', 'finalizado')
                ORDER BY fecha_fin ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $out = [];
        foreach ($rows as $row) {
            $s = sorteo_normalizar_fila($row);
            $mods = sorteo_modalidades_activas($s);
            $out[] = array_merge($s, [
                'modalidades' => $mods,
                'habilitar_boleta' => $mods['pedido_tienda'],
                'habilitar_compra' => $mods['compra_tickets'],
                'habilitar_gratis' => $mods['gratis'],
                'habilitar_pedido' => $mods['pedido_tienda'] || $mods['pedido_delivery'],
            ]);
        }

        return $out;
    });

    if (!is_array($all)) {
        $all = [];
    }

    $filtered = array_values(array_filter($all, static function (array $s) use ($tab): bool {
        $fin = sorteos_listar_esta_finalizado($s);
        if ($tab === 'finalizados') {
            return $fin;
        }
        if ($tab === 'activos') {
            return !$fin;
        }
        return true;
    }));

    usort($filtered, static function (array $a, array $b) use ($tab): int {
        $ea = strtotime(str_replace(' ', 'T', (string) ($a['fecha_fin'] ?? ''))) ?: 0;
        $eb = strtotime(str_replace(' ', 'T', (string) ($b['fecha_fin'] ?? ''))) ?: 0;
        return $tab === 'finalizados' ? ($eb <=> $ea) : ($ea <=> $eb);
    });

    if ($perPage === null) {
        echo json_encode(['ok' => true, 'data' => $filtered], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $meta = admin_pagination_meta($pageReq, $perPage, count($filtered));
    $slice = array_slice($filtered, (int) $meta['offset'], (int) $meta['per_page']);

    echo json_encode([
        'ok' => true,
        'data' => $slice,
        'pagination' => $meta,
        'tab' => $tab,
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    echo json_encode(['ok' => false, 'msg' => 'Error al cargar sorteos'], JSON_UNESCAPED_UNICODE);
}
