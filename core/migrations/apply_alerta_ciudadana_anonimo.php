<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';

date_default_timezone_set('America/Lima');
$pdo->exec('SET NAMES utf8mb4');

$colExists = static function (PDO $pdo, string $column): bool {
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = \'alerta_ciudadana\'
           AND COLUMN_NAME = ?'
    );
    $st->execute([$column]);
    return (int) $st->fetchColumn() > 0;
};

try {
    if (!$colExists($pdo, 'es_anonimo')) {
        $sqlFile = __DIR__ . '/2026_07_11_alerta_ciudadana_anonimo.sql';
        if (!is_readable($sqlFile)) {
            throw new RuntimeException('No se encontró 2026_07_11_alerta_ciudadana_anonimo.sql');
        }
        $pdo->exec((string) file_get_contents($sqlFile));
    }

    echo json_encode([
        'ok' => true,
        'msg' => 'Columna es_anonimo aplicada en alerta_ciudadana',
        'columna' => $colExists($pdo, 'es_anonimo'),
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
