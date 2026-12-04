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
    if (!$existeColumna($pdo, 'materia', 'id_especialidad')) {
        $pdo->exec(
            'ALTER TABLE `materia`
             ADD COLUMN `id_especialidad` int(10) UNSIGNED DEFAULT NULL AFTER `descripcion`,
             ADD KEY `idx_materia_especialidad` (`id_especialidad`)'
        );
    }
    echo json_encode(['ok' => true, 'msg' => 'Especialidad de la materia lista'], JSON_UNESCAPED_UNICODE), PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . PHP_EOL);
    exit(1);
}
