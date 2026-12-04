<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';

date_default_timezone_set('America/Lima');
$pdo->exec('SET NAMES utf8mb4');

$tableExists = static function (PDO $pdo, string $table): bool {
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.tables
         WHERE table_schema = DATABASE() AND table_name = ?'
    );
    $st->execute([$table]);
    return (int) $st->fetchColumn() > 0;
};

$colExists = static function (PDO $pdo, string $column): bool {
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = \'configuracion\' AND COLUMN_NAME = ?'
    );
    $st->execute([$column]);
    return (int) $st->fetchColumn() > 0;
};

try {
    $sqlFile = __DIR__ . '/2026_07_10_alerta_ciudadana.sql';
    if (!is_readable($sqlFile)) {
        throw new RuntimeException('No se encontró 2026_07_10_alerta_ciudadana.sql');
    }
    $pdo->exec((string) file_get_contents($sqlFile));

    if (!$colExists($pdo, 'alerta_ciudadana_dias_vigencia')) {
        $pdo->exec(
            'ALTER TABLE `configuracion` ADD COLUMN `alerta_ciudadana_dias_vigencia` int(11) NOT NULL DEFAULT 30'
        );
    }

    $imgDir = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'img' . DIRECTORY_SEPARATOR . 'alertas_ciudadanas';
    if (!is_dir($imgDir) && !@mkdir($imgDir, 0755, true) && !is_dir($imgDir)) {
        throw new RuntimeException('No se pudo crear img/alertas_ciudadanas');
    }

    echo json_encode([
        'ok' => true,
        'msg' => 'Módulo Alerta Ciudadana: tabla y configuración aplicadas',
        'tabla' => $tableExists($pdo, 'alerta_ciudadana'),
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
