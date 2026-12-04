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
    if (!$existeColumna($pdo, 'organo_judicial', 'id_distrito_judicial')) {
        $despues = $existeColumna($pdo, 'organo_judicial', 'id_sede') ? ' AFTER `id_sede`' : '';
        $pdo->exec(
            "ALTER TABLE `organo_judicial`
             ADD COLUMN `id_distrito_judicial` int(10) UNSIGNED DEFAULT NULL{$despues},
             ADD KEY `idx_organo_judicial_distrito` (`id_distrito_judicial`)"
        );
    }
    echo json_encode(['ok' => true, 'msg' => 'Distrito del órgano jurisdiccional listo'], JSON_UNESCAPED_UNICODE), PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . PHP_EOL);
    exit(1);
}
