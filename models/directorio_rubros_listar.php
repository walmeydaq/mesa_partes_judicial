<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

require __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../includes/cache_helper.php';
require_once __DIR__ . '/../includes/directorio_rubro_grupo_helper.php';

cache_send_public_headers(600);

try {
    $response = cache_remember('directorio_rubros:v2', 600, static function () use ($pdo): array {
        $stmt = $pdo->query(
            "SELECT r.id_rubro, r.nombre, r.slug, r.icono, r.mostrar_portada, r.id_grupo,
                    g.nombre AS grupo_nombre, g.slug AS grupo_slug
             FROM directorio_rubro r
             LEFT JOIN directorio_rubro_grupo g ON g.id_grupo = r.id_grupo
             WHERE r.estado = 'activo'
             ORDER BY r.orden ASC, r.nombre ASC"
        );

        return ['ok' => true, 'items' => $stmt->fetchAll(PDO::FETCH_ASSOC)];
    });
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Error al cargar rubros']);
}
