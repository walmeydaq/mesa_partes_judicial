<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');



require __DIR__ . '/../core/db.php';

require_once __DIR__ . '/producto_publico.php';
require_once __DIR__ . '/../includes/asociado_logistico_helper.php';



$id = isset($_GET['id_producto']) ? (int) $_GET['id_producto'] : (isset($_GET['id']) ? (int) $_GET['id'] : 0);



if ($id <= 0) {

    echo json_encode(['ok' => false, 'msg' => 'id inválido'], JSON_UNESCAPED_UNICODE);

    exit;

}



$row = producto_publico_fila_por_id($pdo, $id);



if (!$row) {

    echo json_encode(['ok' => false, 'msg' => 'Producto no encontrado'], JSON_UNESCAPED_UNICODE);

    exit;

}

$stmtAsoc = $pdo->prepare('SELECT id_asociado FROM producto WHERE id_producto = ? LIMIT 1');
$stmtAsoc->execute([$id]);
$idAsoc = (int) ($stmtAsoc->fetchColumn() ?: 0);
$motivo = ($idAsoc > 0) ? asociado_motivo_solo_programado($pdo, $idAsoc) : null;
$row['id_asociado'] = $idAsoc > 0 ? $idAsoc : null;
$row['solo_envio_programado'] = ($motivo !== null);
$row['motivo_solo_programado'] = $motivo;

echo json_encode(['ok' => true, 'producto' => $row], JSON_UNESCAPED_UNICODE);

