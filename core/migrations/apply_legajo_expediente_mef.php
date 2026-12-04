<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';

date_default_timezone_set('America/Lima');
$pdo->exec('SET NAMES utf8mb4');

$columnExists = static function (PDO $pdo, string $table, string $column): bool {
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.columns
         WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?'
    );
    $st->execute([$table, $column]);

    return (int) $st->fetchColumn() > 0;
};

try {
    if (!$columnExists($pdo, 'legajo_expediente', 'clase')) {
        $pdo->exec(
            "ALTER TABLE `legajo_expediente`
             ADD COLUMN `clase` char(2) NOT NULL DEFAULT 'EX' AFTER `predeterminado`"
        );
    }
    if (!$columnExists($pdo, 'legajo_expediente', 'registrado_mef')) {
        $pdo->exec(
            "ALTER TABLE `legajo_expediente`
             ADD COLUMN `registrado_mef` tinyint(1) NOT NULL DEFAULT 0 AFTER `observacion`"
        );
    }

    $pdo->exec(
        "UPDATE `legajo_expediente` e
         INNER JOIN `legajo` l ON l.id = e.id_legajo
         SET e.clase = 'CA'
         WHERE l.tipo = 'LF'"
    );

    $sqlFile = __DIR__ . '/2026_09_29_legajo_expediente_mef.sql';
    if (!is_readable($sqlFile)) {
        throw new RuntimeException('No se encontró 2026_09_29_legajo_expediente_mef.sql');
    }
    $pdo->exec((string) file_get_contents($sqlFile));

    echo json_encode(['ok' => true, 'msg' => 'Expediente: clase, MEF y partes aplicados'], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
