<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';
require_once __DIR__ . '/../../includes/guia_turistica_helper.php';

$pdo->exec("SET NAMES utf8mb4");

function guia_videos_table_exists(PDO $pdo): bool
{
    $st = $pdo->query("SHOW TABLES LIKE 'guia_punto_video'");
    return (bool) $st->fetchColumn();
}

try {
    if (!guia_videos_table_exists($pdo)) {
        $sqlFile = __DIR__ . '/2026_07_11_guia_punto_videos.sql';
        if (!is_readable($sqlFile)) {
            throw new RuntimeException('No se encontró 2026_07_11_guia_punto_videos.sql');
        }
        $pdo->exec((string) file_get_contents($sqlFile));
    }

    $stLegacy = $pdo->query(
        "SELECT id_punto, url_youtube FROM guia_punto
         WHERE url_youtube IS NOT NULL AND TRIM(url_youtube) <> ''"
    );
    $ins = $pdo->prepare(
        'INSERT INTO guia_punto_video (id_punto, url_youtube, orden, estado)
         SELECT ?, ?, 1, \'activo\'
         WHERE NOT EXISTS (
            SELECT 1 FROM guia_punto_video WHERE id_punto = ? LIMIT 1
         )'
    );
    $migrated = 0;
    while ($row = $stLegacy->fetch(PDO::FETCH_ASSOC)) {
        $idPunto = (int) ($row['id_punto'] ?? 0);
        $url = guia_youtube_normalizar((string) ($row['url_youtube'] ?? ''));
        if ($idPunto <= 0 || $url === null) {
            continue;
        }
        $ins->execute([$idPunto, $url, $idPunto]);
        if ($ins->rowCount() > 0) {
            $migrated++;
        }
        guia_punto_sync_youtube_legacy($pdo, $idPunto);
    }

    echo json_encode([
        'ok' => true,
        'msg' => 'Tabla guia_punto_video lista',
        'migrados' => $migrated,
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
    exit(1);
}
