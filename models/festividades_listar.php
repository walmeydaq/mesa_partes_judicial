<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../includes/evento_local_helper.php';

$year = (int) ($_GET['year'] ?? date('Y'));
if ($year < 2000 || $year > 2100) {
    $year = (int) date('Y');
}

try {
    $st = $pdo->query(
        "SELECT e.id_evento, e.titulo, e.slug, e.descripcion, e.url_imagen, e.fecha_inicio, e.fecha_fin,
                e.lugar, e.mes, e.dia, c.nombre AS categoria_nombre
         FROM evento_local e
         LEFT JOIN evento_local_categoria c ON c.id_categoria = e.id_categoria
         WHERE e.estado = 'publicado' AND e.es_festividad = 1
         ORDER BY e.mes ASC, e.dia ASC, e.titulo ASC"
    );
    $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    $items = [];
    foreach ($rows as $row) {
        $item = evento_local_festividad_formatear_calendario($row, $year);
        if ((int) $item['mes'] < 1 || (int) $item['dia'] < 1) {
            continue;
        }
        $items[] = $item;
    }

    echo json_encode([
        'ok' => true,
        'year' => $year,
        'items' => $items,
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('festividades_listar: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Error al listar Festividades'], JSON_UNESCAPED_UNICODE);
}
