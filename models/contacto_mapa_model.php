<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

require __DIR__ . '/../core/db.php';

try {
    // Seleccionamos solo tiendas activas y que tengan coordenadas
    $sql = "SELECT nombre, direccion, latitud, longitud, telefono 
            FROM establecimientos 
            WHERE estado = 1 AND latitud IS NOT NULL AND longitud IS NOT NULL";
            
    $stmt = $pdo->query($sql);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['ok' => true, 'tiendas' => $rows], JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Error al cargar mapa'], JSON_UNESCAPED_UNICODE);
}