<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';

date_default_timezone_set('America/Lima');
$pdo->exec('SET NAMES utf8mb4');

$tablas = [
    'distrito_judicial',
    'organo_judicial',
    'especialidad',
    'materia',
    'via_procedimental',
    'area_trabajo',
    'cargo',
];

$tableExists = static function (PDO $pdo, string $table): bool {
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.tables
         WHERE table_schema = DATABASE() AND table_name = ?'
    );
    $st->execute([$table]);

    return (int) $st->fetchColumn() > 0;
};

try {
    foreach ($tablas as $tabla) {
        if (!$tableExists($pdo, $tabla)) {
            continue;
        }
        $pdo->exec("UPDATE `{$tabla}` SET `codigo` = CONCAT('~', `id`)");
        $pdo->exec("UPDATE `{$tabla}` SET `codigo` = CAST(`id` AS CHAR)");
    }
    echo json_encode(['ok' => true, 'msg' => 'Códigos de catálogo alineados al id'], JSON_UNESCAPED_UNICODE), PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . PHP_EOL);
    exit(1);
}
