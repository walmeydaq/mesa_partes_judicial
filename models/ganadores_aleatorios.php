<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../includes/cache_helper.php';

try {
    $limit = 15;
    $cacheKey = 'ganadores_aleatorios:' . date('Y-m-d-H');
    $fotos = cache_remember($cacheKey, 3600, static function () use ($pdo, $limit): array {
        $total = (int) $pdo->query('SELECT COUNT(*) FROM sorteo_ganadores_fotos')->fetchColumn();
        $offset = $total > $limit ? random_int(0, $total - $limit) : 0;

        $sql = 'SELECT url_foto FROM sorteo_ganadores_fotos ORDER BY id_foto ASC LIMIT :lim OFFSET :off';
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':off', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    });

    echo json_encode(['ok' => true, 'data' => $fotos]);
} catch (Throwable $e) {
    echo json_encode(['ok' => false, 'msg' => 'Error al cargar fotos']);
}
