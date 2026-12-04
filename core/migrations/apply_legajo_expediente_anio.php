<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';

date_default_timezone_set('America/Lima');
$pdo->exec('SET NAMES utf8mb4');

$existeColumna = static function (PDO $pdo, string $tabla, string $columna): bool {
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.columns
         WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?'
    );
    $st->execute([$tabla, $columna]);

    return (int) $st->fetchColumn() > 0;
};

try {
    foreach (['legajo', 'legajo_expediente'] as $tabla) {
        if ($existeColumna($pdo, $tabla, 'exp_anio')) {
            continue;
        }
        $pdo->exec(
            "ALTER TABLE `{$tabla}` ADD COLUMN `exp_anio` char(4) NOT NULL DEFAULT '' AFTER `nro_externo`"
        );
    }
    echo json_encode(['ok' => true, 'msg' => 'Año del expediente listo'], JSON_UNESCAPED_UNICODE), PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . PHP_EOL);
    exit(1);
}
