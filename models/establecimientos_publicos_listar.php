<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/security_helper.php';
// models/establecimientos_publicos_listar.php
header('Content-Type: application/json; charset=utf-8');

require __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../includes/cache_helper.php';

try {
    $rows = cache_remember('establecimientos_publicos:v1', 300, static function () use ($pdo): array {
        $sql = "SELECT 
                    id_establecimiento,
                    nombre,
                    ubigeo,
                    direccion,
                    telefono,
                    correo,
                    tiene_tienda_fisica,
                    envio_domicilio,
                    monto_min_delivery,
                    permite_checkout_sin_registro,
                    es_principal,
                    estado
                FROM establecimientos
                WHERE estado = 1
                ORDER BY nombre";
        $stmt = $pdo->query($sql);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    });

    echo json_encode(is_array($rows) ? $rows : [], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'error' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
