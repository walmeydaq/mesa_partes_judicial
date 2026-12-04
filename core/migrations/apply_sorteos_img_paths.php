<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';
require_once __DIR__ . '/../../includes/sorteos_media_helper.php';

date_default_timezone_set('America/Lima');

try {
    $projectRoot = dirname(__DIR__, 2);
    $filesMoved = sorteos_media_migrate_filesystem($projectRoot);
    $dbUpdated = sorteos_media_migrate_database($pdo);

    echo json_encode([
        'ok' => true,
        'msg' => 'Rutas de sorteos migradas',
        'files_moved' => $filesMoved,
        'db_updated' => $dbUpdated,
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
