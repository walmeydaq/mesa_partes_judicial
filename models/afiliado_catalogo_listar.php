<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
date_default_timezone_set('America/Lima');

require __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../includes/client_ip.php';
require_once __DIR__ . '/../includes/rate_limiter.php';
require_once __DIR__ . '/../includes/directorio_catalogo_helper.php';
require_once __DIR__ . '/../includes/directorio_plan_helper.php';
require_once __DIR__ . '/../includes/directorio_horario_helper.php';

$rl = rate_limit_hit('afiliado_catalogo_listar', client_ip(), 60, 60);
if ($rl['blocked']) {
    http_response_code(429);
    echo json_encode(['ok' => false, 'error' => 'Demasiadas solicitudes']);
    exit;
}

$slug = trim((string) ($_GET['slug'] ?? ''));
if ($slug === '') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Slug requerido']);
    exit;
}

try {
    $st = $pdo->prepare(directorio_afiliado_select_base() . " WHERE a.estado = 'activo' AND a.slug = ? LIMIT 1");
    $st->execute([$slug]);
    $afiliadoRow = $st->fetch(PDO::FETCH_ASSOC);

    if (!$afiliadoRow || !directorio_catalogo_publico_habilitado($pdo, $afiliadoRow)) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'error' => 'Catálogo no disponible']);
        exit;
    }

    $idAfiliado = (int) $afiliadoRow['id_afiliado'];
    $cfg = directorio_catalogo_config_obtener($pdo, $idAfiliado);
    $fondo = directorio_catalogo_fondo_publico($cfg);
    $estado = directorio_catalogo_estado_publico($pdo, $afiliadoRow);
    $planFeatures = directorio_afiliado_plan_features($pdo, $afiliadoRow);

    $stCat = $pdo->prepare(
        "SELECT id_categoria, nombre, slug FROM directorio_afiliado_catalogo_categoria
         WHERE id_afiliado = ? AND estado = 'activo' ORDER BY orden ASC, nombre ASC"
    );
    $stCat->execute([$idAfiliado]);
    $categorias = $stCat->fetchAll(PDO::FETCH_ASSOC);

    $stItems = $pdo->prepare(
        'SELECT i.*, c.nombre AS categoria_nombre FROM directorio_afiliado_catalogo_item i
         LEFT JOIN directorio_afiliado_catalogo_categoria c ON c.id_categoria = i.id_categoria
         WHERE i.id_afiliado = ? AND i.estado = \'activo\'
         ORDER BY i.orden ASC, i.nombre ASC'
    );
    $stItems->execute([$idAfiliado]);
    $itemRows = $stItems->fetchAll(PDO::FETCH_ASSOC);
    $idsItem = [];
    foreach ($itemRows as $itemRow) {
        $idItem = (int) ($itemRow['id_item'] ?? 0);
        if ($idItem > 0) {
            $idsItem[$idItem] = $idItem;
        }
    }
    $itemsBatchContext = directorio_catalogo_items_batch_context($pdo, array_values($idsItem));
    $items = [];
    foreach ($itemRows as $row) {
        $items[] = directorio_catalogo_formatear_item($pdo, $row, true, $itemsBatchContext);
    }

    $logotipo = !empty($planFeatures['logotipo']) ? directorio_imagen_url($afiliadoRow['logotipo'] ?? null) : '';

    echo json_encode([
        'ok' => true,
        'afiliado' => [
            'nombre_comercial' => (string) ($afiliadoRow['nombre_comercial'] ?? ''),
            'rubro' => (string) ($afiliadoRow['rubro_nombre'] ?? ''),
            'slug' => $slug,
            'logotipo' => $logotipo,
            'perfil_url' => directorio_afiliado_public_url($slug),
            'catalogo_url' => directorio_catalogo_url($slug),
        ],
        'config' => [
            'titulo' => trim((string) ($cfg['titulo_catalogo'] ?? '')) ?: (string) ($afiliadoRow['nombre_comercial'] ?? ''),
            'fondo' => $fondo,
            'pedido_activo' => (int) ($cfg['pedido_activo'] ?? 1) === 1,
            'vista_categorias' => in_array((string) ($cfg['vista_categorias'] ?? 'combo'), ['combo', 'acordeon'], true)
                ? (string) $cfg['vista_categorias']
                : 'combo',
            'visitas' => (int) ($cfg['visitas'] ?? 0),
            'visitas_texto' => directorio_catalogo_format_visitas_label((int) ($cfg['visitas'] ?? 0)),
        ],
        'categorias' => $categorias,
        'items' => $items,
        'abierto' => $estado['abierto'],
        'estado_texto' => $estado['estado_texto'],
        'pedido_activo' => $estado['pedido_activo'],
        'puede_enviar_pedido' => $estado['puede_enviar_pedido'],
        'whatsapp_url_base' => $estado['whatsapp'] !== ''
            ? directorio_afiliado_whatsapp_url($estado['whatsapp'], (string) ($afiliadoRow['nombre_comercial'] ?? ''))
            : '',
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Error al cargar catálogo']);
}
