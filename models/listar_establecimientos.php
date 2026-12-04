<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

// Ajusta la ruta si tu archivo db.php está en otro lugar relativo
require_once __DIR__ . '/../core/db.php';

try {
    // Consultamos solo las tiendas activas (estado = 1)
    // Ordenamos primero por la principal (es_principal DESC) y luego alfabéticamente
    $sql = "SELECT nombre, direccion, telefono, es_principal 
            FROM establecimientos 
            WHERE estado = 1 
            ORDER BY es_principal DESC, nombre ASC";

    $stmt = $pdo->query($sql);
    $establecimientos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode($establecimientos, JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {
    // En caso de error, devolvemos un array vacío
    echo json_encode([]);
}
?>