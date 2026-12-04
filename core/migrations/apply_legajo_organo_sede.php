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
    if (!$existeTabla($pdo, 'sede')) {
        $pdo->exec(
            "CREATE TABLE `sede` (
              `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
              `codigo` varchar(12) NOT NULL,
              `descripcion` varchar(120) NOT NULL,
              `estado` varchar(10) NOT NULL DEFAULT 'activo',
              PRIMARY KEY (`id`),
              UNIQUE KEY `uk_sede_codigo` (`codigo`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }
    if ($existeTabla($pdo, 'organo_judicial') && !$existeColumna($pdo, 'organo_judicial', 'id_sede')) {
        $pdo->exec(
            'ALTER TABLE `organo_judicial`
             ADD COLUMN `id_sede` int(10) UNSIGNED DEFAULT NULL AFTER `descripcion`,
             ADD KEY `idx_organo_judicial_sede` (`id_sede`)'
        );
    }
    echo json_encode(['ok' => true, 'msg' => 'Sede de órgano jurisdiccional lista'], JSON_UNESCAPED_UNICODE), PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . PHP_EOL);
    exit(1);
}
