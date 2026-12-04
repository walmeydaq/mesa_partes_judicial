<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

require __DIR__ . '/../core/db.php';

$id = isset($_GET['id_producto']) ? (int)$_GET['id_producto'] : (isset($_GET['id']) ? (int)$_GET['id'] : 0);

if ($id <= 0) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'msg' => 'id_producto requerido'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $chk = $pdo->prepare('SELECT 1 FROM producto WHERE id_producto = ? LIMIT 1');
    $chk->execute([$id]);
    if (!$chk->fetchColumn()) {
        echo json_encode(['ok' => true, 'caracteristicas' => []], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $stmtC = $pdo->prepare(
        'SELECT id_caracteristica, titulo, titulo_ficha, tipo, obligatorio, orden
         FROM producto_caracteristica WHERE id_producto = ?
         ORDER BY orden ASC, id_caracteristica ASC'
    );
    $stmtC->execute([$id]);
    $caracteristicas = $stmtC->fetchAll(PDO::FETCH_ASSOC);

    $stmtO = $pdo->prepare(
        'SELECT etiqueta, precio_extra FROM producto_caracteristica_opcion
         WHERE id_caracteristica = ? ORDER BY orden ASC, id_opcion ASC'
    );

    foreach ($caracteristicas as $k => $car) {
        $stmtO->execute([(int)$car['id_caracteristica']]);
        $ops = [];
        foreach ($stmtO->fetchAll(PDO::FETCH_ASSOC) as $opRow) {
            $ops[] = [
                'etiqueta' => (string) $opRow['etiqueta'],
                'precio_extra' => round((float) ($opRow['precio_extra'] ?? 0), 2),
            ];
        }
        $caracteristicas[$k]['opciones'] = $ops;
        $caracteristicas[$k]['obligatorio'] = (int)$car['obligatorio'];
        $caracteristicas[$k]['titulo_ficha'] = $car['titulo_ficha'] ?? null;
    }

    echo json_encode(['ok' => true, 'caracteristicas' => $caracteristicas], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Error al cargar características'], JSON_UNESCAPED_UNICODE);
}
