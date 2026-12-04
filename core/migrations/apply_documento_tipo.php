<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';

date_default_timezone_set('America/Lima');
$pdo->exec('SET NAMES utf8mb4');

$existeTabla = static function (PDO $pdo, string $tabla): bool {
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.tables
         WHERE table_schema = DATABASE() AND table_name = ?'
    );
    $st->execute([$tabla]);

    return (int) $st->fetchColumn() > 0;
};

$existeColumna = static function (PDO $pdo, string $tabla, string $columna): bool {
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.columns
         WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?'
    );
    $st->execute([$tabla, $columna]);

    return (int) $st->fetchColumn() > 0;
};

try {
    if ($existeTabla($pdo, 'tipo_escrito') && !$existeTabla($pdo, 'tipo_doc')) {
        $pdo->exec('RENAME TABLE `tipo_escrito` TO `tipo_doc`');
    }
    if (!$existeTabla($pdo, 'tipo_doc')) {
        throw new RuntimeException('Falta la tabla tipo_doc. Ejecute antes apply_documento.php.');
    }

    if ($existeColumna($pdo, 'documento', 'anio') && !$existeColumna($pdo, 'documento', 'anio_serie')) {
        $pdo->exec(
            'ALTER TABLE `documento`
             CHANGE `anio` `anio_serie` smallint(5) UNSIGNED NOT NULL'
        );
    }
    if ($existeColumna($pdo, 'documento', 'id_tipo_escrito')) {
        $pdo->exec(
            'ALTER TABLE `documento`
             CHANGE `id_tipo_escrito` `id_tipo_doc` int(10) UNSIGNED NOT NULL'
        );
    }
    if ($existeColumna($pdo, 'documento', 'nro_escrito')) {
        $pdo->exec(
            "ALTER TABLE `documento`
             CHANGE `nro_escrito` `nro` varchar(20) NOT NULL DEFAULT ''"
        );
    }
    if ($existeColumna($pdo, 'documento', 'anio_escrito')) {
        $pdo->exec(
            "ALTER TABLE `documento`
             CHANGE `anio_escrito` `anio` char(4) NOT NULL DEFAULT ''"
        );
    }

    $pdo->exec(
        "INSERT INTO `tipo_doc` (`codigo`, `descripcion`, `estado`)
         SELECT 'RESOLUCION', 'Resolución', 'activo' FROM DUAL
         WHERE NOT EXISTS (SELECT 1 FROM `tipo_doc` WHERE `codigo` = 'RESOLUCION')"
    );

    echo json_encode(['ok' => true, 'msg' => 'Tipo de documento, número y año listos'], JSON_UNESCAPED_UNICODE), PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . PHP_EOL);
    exit(1);
}
