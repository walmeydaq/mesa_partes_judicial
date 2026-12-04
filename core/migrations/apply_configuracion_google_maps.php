<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';

date_default_timezone_set('America/Lima');
$pdo->exec('SET NAMES utf8mb4');

$colExists = static function (PDO $pdo, string $column): bool {
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = \'configuracion\' AND COLUMN_NAME = ?'
    );
    $st->execute([$column]);
    return (int) $st->fetchColumn() > 0;
};

try {
    $changes = [];

    if (!$colExists($pdo, 'google_maps_api_key')) {
        $pdo->exec(
            'ALTER TABLE `configuracion`
             ADD COLUMN `google_maps_api_key` VARCHAR(255) NULL DEFAULT NULL
             COMMENT \'API key de Google Maps para el sitio\''
        );
        $changes[] = 'google_maps_api_key';
    }

    echo json_encode([
        'ok' => true,
        'msg' => 'Columna Google Maps en configuracion',
        'changes' => $changes,
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
