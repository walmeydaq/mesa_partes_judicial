<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/security_helper.php';
security_session_start();
require __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../includes/marketplace_helper.php';
require_once __DIR__ . '/../admin/includes/pagination_helper.php';

$action = (string) ($_GET['action'] ?? $_POST['action'] ?? 'listar');
$haySesion = !empty($_SESSION['usuario']['id']);

try {
    $cfg = marketplace_config($pdo);
    if (!$cfg['activo'] && $action !== 'categorias') {
        echo json_encode(['ok' => false, 'msg' => 'El Marketplace no está disponible.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'categorias') {
        echo json_encode(['ok' => true, 'data' => marketplace_categorias_activas($pdo)], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'listar') {
        $pageReq = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = admin_pagination_allowed_per_page(
            isset($_GET['per_page']) ? (int) $_GET['per_page'] : 15,
            [5, 12, 15, 24, 25, 48, 50, 100]
        );
        $filtros = [
            'q' => trim((string) ($_GET['q'] ?? '')),
            'categoria' => (int) ($_GET['categoria'] ?? 0),
            'condicion' => trim((string) ($_GET['condicion'] ?? '')),
            'id_distrito' => (int) ($_GET['distrito'] ?? $_GET['id_distrito'] ?? 0),
            'precio_min' => $_GET['precio_min'] ?? '',
            'precio_max' => $_GET['precio_max'] ?? '',
            'sort' => (string) ($_GET['sort'] ?? 'fecha_registro'),
            'dir' => (string) ($_GET['dir'] ?? 'DESC'),
        ];
        if ($filtros['id_distrito'] > 0) {
            $distRow = marketplace_distrito_por_id($pdo, $filtros['id_distrito']);
            if ($distRow) {
                $filtros['distrito_nombre'] = (string) $distRow['nombre'];
            }
        }
        $total = marketplace_listar_count($pdo, $filtros, true);
        $meta = admin_pagination_meta($pageReq, $perPage, $total);
        $rows = marketplace_listar($pdo, $filtros, $meta['per_page'], $meta['offset'], true);
        $out = [];
        foreach ($rows as $r) {
            $out[] = [
                'id_producto' => (int) $r['id_producto'],
                'titulo' => $r['titulo'],
                'slug' => $r['slug'],
                'precio_label' => marketplace_precio_label($r),
                'condicion_label' => marketplace_condicion_label((string) ($r['condicion'] ?? 'usado')),
                'categoria_nombre' => $r['categoria_nombre'] ?? '',
                'distrito' => $r['distrito'] ?? '',
                'imagen_principal_url' => $r['imagen_principal_url'] ?? '',
                'url_publica' => $r['url_publica'] ?? '',
                'destacado' => (int) ($r['destacado'] ?? 0),
                'visitas' => (int) ($r['visitas'] ?? 0),
            ];
        }
        echo json_encode(['ok' => true, 'data' => $out, 'pagination' => $meta], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'detalle') {
        $slug = trim((string) ($_GET['slug'] ?? ''));
        $id = (int) ($_GET['id'] ?? 0);
        $row = $slug !== ''
            ? marketplace_obtener_por_slug($pdo, $slug, $haySesion)
            : marketplace_obtener_por_id($pdo, $id, $haySesion);
        if (!$row || (string) ($row['estado'] ?? '') !== 'activo') {
            http_response_code(404);
            echo json_encode(['ok' => false, 'msg' => 'Producto no encontrado.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        marketplace_registrar_visita($pdo, (int) $row['id_producto']);
        $row['visitas'] = (int) ($row['visitas'] ?? 0) + 1;
        $row['precio_label'] = marketplace_precio_label($row);
        $row['condicion_label'] = marketplace_condicion_label((string) ($row['condicion'] ?? 'usado'));
        $row['requiere_login'] = !$haySesion;
        echo json_encode(['ok' => true, 'data' => $row], JSON_UNESCAPED_UNICODE);
        exit;
    }

    throw new RuntimeException('Acción no válida.');
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'msg' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
