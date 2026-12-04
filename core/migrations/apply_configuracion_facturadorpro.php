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

    if (!$colExists($pdo, 'facturadorpro_api_url')) {
        $pdo->exec(
            'ALTER TABLE `configuracion`
             ADD COLUMN `facturadorpro_api_url` VARCHAR(255) NULL DEFAULT NULL
             COMMENT \'URL base API Facturador PRO (termina en /api/)\''
        );
        $changes[] = 'facturadorpro_api_url';
    }

    if (!$colExists($pdo, 'facturadorpro_api_token')) {
        $pdo->exec(
            'ALTER TABLE `configuracion`
             ADD COLUMN `facturadorpro_api_token` VARCHAR(255) NULL DEFAULT NULL
             COMMENT \'API TOKEN Facturador PRO\''
        );
        $changes[] = 'facturadorpro_api_token';
    }

    echo json_encode([
        'ok' => true,
        'msg' => 'Columnas Facturador PRO en configuracion',
        'changes' => $changes,
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
