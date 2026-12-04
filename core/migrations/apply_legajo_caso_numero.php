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

$agregar = static function (PDO $pdo, string $tabla) use ($existeColumna): void {
    if ($existeColumna($pdo, $tabla, 'caso_anio')) {
        return;
    }
    $pdo->exec(
        "ALTER TABLE `{$tabla}`
         ADD COLUMN `caso_anio` char(4) NOT NULL DEFAULT '' AFTER `nro_caso`,
         ADD COLUMN `caso_correlativo` varchar(10) NOT NULL DEFAULT '' AFTER `caso_anio`"
    );
};

try {
    $agregar($pdo, 'legajo');
    $agregar($pdo, 'legajo_expediente');
    echo json_encode(['ok' => true, 'msg' => 'Número, año y correlativo del caso listos'], JSON_UNESCAPED_UNICODE), PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . PHP_EOL);
    exit(1);
}
