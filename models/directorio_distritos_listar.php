<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

require __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../includes/cache_helper.php';

cache_send_public_headers(1800);

try {
    $response = cache_remember('directorio_distritos:v1', 1800, static function () use ($pdo): array {
        $stmt = $pdo->query(
            "SELECT id_distrito, nombre FROM distritos
             WHERE id_provincia = (SELECT id_provincia FROM distritos WHERE id_distrito = 1 LIMIT 1)
             ORDER BY nombre ASC"
        );

        return ['ok' => true, 'items' => $stmt->fetchAll(PDO::FETCH_ASSOC)];
    });
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Error al cargar distritos']);
}
