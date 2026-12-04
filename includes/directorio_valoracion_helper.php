<?php
declare(strict_types=1);

require_once __DIR__ . '/directorio_horario_helper.php';

const DIRECTORIO_VALORACION_LISTA_MAX = 50;

/**
 * @return array{items: list<array<string, mixed>>, total: int, page: int, per_page: int, total_pages: int}
 */
function directorio_valoracion_listar_usuario(
    PDO $pdo,
    int $idUsuario,
    int $page,
    int $perPage,
    ?int $maxTotal = null
): array {
    if ($idUsuario <= 0) {
        return [
            'items' => [],
            'total' => 0,
            'page' => 1,
            'per_page' => max(1, $perPage),
            'total_pages' => 1,
        ];
    }

    $page = max(1, $page);
    $perPage = max(1, min(100, $perPage));
    $offset = ($page - 1) * $perPage;

    $stmtCount = $pdo->prepare('SELECT COUNT(*) FROM directorio_afiliado_valoracion WHERE id_usuario = ?');
    $stmtCount->execute([$idUsuario]);
    $totalAll = (int) $stmtCount->fetchColumn();
    if ($maxTotal !== null && $maxTotal > 0) {
        $total = min($totalAll, max(1, $maxTotal));
    } else {
        $total = $totalAll;
    }
    $totalPages = max(1, (int) ceil($total / $perPage));

    if ($offset >= $total) {
        return [
            'items' => [],
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => $totalPages,
        ];
    }

    $limit = min($perPage, $total - $offset);
    $baseSelect = "SELECT v.id_valoracion, v.id_afiliado, v.puntuacion, v.comentario, v.estado, v.fecha_valoracion,
                a.nombre_comercial, a.slug
         FROM directorio_afiliado_valoracion v
         INNER JOIN directorio_afiliados a ON a.id_afiliado = v.id_afiliado
         WHERE v.id_usuario = ?";

    if ($maxTotal !== null && $maxTotal > 0) {
        $maxTotal = max(1, $maxTotal);
        $sql = "SELECT * FROM (
            {$baseSelect}
            ORDER BY v.fecha_valoracion DESC, v.id_valoracion DESC
            LIMIT {$maxTotal}
        ) AS ultimos
        ORDER BY fecha_valoracion DESC, id_valoracion DESC
        LIMIT {$limit} OFFSET {$offset}";
    } else {
        $sql = "{$baseSelect}
         ORDER BY v.fecha_valoracion DESC, v.id_valoracion DESC
         LIMIT {$limit} OFFSET {$offset}";
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$idUsuario]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

    foreach ($items as &$row) {
        $slug = (string) ($row['slug'] ?? '');
        $row['afiliado'] = (string) ($row['nombre_comercial'] ?? 'Afiliado');
        $row['afiliado_url'] = $slug !== '' ? directorio_afiliado_public_url($slug) : '';
        $row['fecha_valoracion'] = (string) ($row['fecha_valoracion'] ?? '');
    }
    unset($row);

    return [
        'items' => $items,
        'total' => $total,
        'page' => $page,
        'per_page' => $perPage,
        'total_pages' => $totalPages,
    ];
}
