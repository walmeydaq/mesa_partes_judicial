<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';

date_default_timezone_set('America/Lima');
$pdo->exec('SET NAMES utf8mb4');

$alta = static function (PDO $pdo, string $codigo, string $descripcion): void {
    $st = $pdo->prepare('SELECT id FROM tipo_parte WHERE codigo = ? LIMIT 1');
    $st->execute([$codigo]);
    if ((int) $st->fetchColumn() > 0) {
        return;
    }
    $pdo->prepare('INSERT INTO tipo_parte (codigo, descripcion, estado) VALUES (?, ?, ?)')
        ->execute([$codigo, $descripcion, 'activo']);
};

try {
    $alta($pdo, 'DEM', 'Demandante');
    $alta($pdo, 'DDO', 'Demandado');
    echo json_encode(['ok' => true, 'msg' => 'Demandante y demandado listos'], JSON_UNESCAPED_UNICODE), PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . PHP_EOL);
    exit(1);
}
