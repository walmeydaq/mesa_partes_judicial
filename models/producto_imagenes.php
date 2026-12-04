<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

require __DIR__ . '/../core/db.php';

$id = isset($_GET['id_producto']) ? (int)$_GET['id_producto'] : 0;
if ($id <= 0) {
  echo json_encode(['ok' => false, 'msg' => 'ID inválido', 'imagenes' => []], JSON_UNESCAPED_UNICODE);
  exit;
}

$sql = "SELECT pi.url_imagen
        FROM producto_imagen pi
        INNER JOIN producto p ON p.id_producto = pi.id_producto
        INNER JOIN categoria c ON c.id_categoria = p.id_categoria
        WHERE pi.id_producto = :id
          AND p.estado = 'activo'
          AND c.estado = 'activo'
        ORDER BY pi.orden ASC, pi.id_imagen ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute([':id' => $id]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$imagenes = [];
foreach ($rows as $r) {
  if (!empty($r['url_imagen'])) {
    $imagenes[] = ['url_imagen' => $r['url_imagen']];
  }
}

echo json_encode(['ok' => true, 'imagenes' => $imagenes], JSON_UNESCAPED_UNICODE);
