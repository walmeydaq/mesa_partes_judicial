<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';

$pdo->exec("SET NAMES utf8mb4");

$alterEvento = static function (PDO $pdo, string $table, string $column, string $definition): void {
    $st = $pdo->prepare('SHOW COLUMNS FROM `' . $table . '` LIKE ?');
    $st->execute([$column]);
    if (!$st->fetch()) {
        $pdo->exec('ALTER TABLE `' . $table . '` ADD COLUMN `' . $column . '` ' . $definition);
    }
};

$alterEvento($pdo, 'evento_local', 'latitud', 'DECIMAL(10,7) DEFAULT NULL AFTER `lugar`');
$alterEvento($pdo, 'evento_local', 'longitud', 'DECIMAL(10,7) DEFAULT NULL AFTER `latitud`');
$alterEvento($pdo, 'evento_local_solicitud', 'url_imagen', 'VARCHAR(255) DEFAULT NULL AFTER `lugar`');
$alterEvento($pdo, 'evento_local_solicitud', 'latitud', 'DECIMAL(10,7) DEFAULT NULL AFTER `url_imagen`');
$alterEvento($pdo, 'evento_local_solicitud', 'longitud', 'DECIMAL(10,7) DEFAULT NULL AFTER `latitud`');

$imgDir = __DIR__ . '/../../img/eventos_locales';
if (!is_dir($imgDir) && !mkdir($imgDir, 0755, true) && !is_dir($imgDir)) {
    echo json_encode(['ok' => false, 'error' => 'No se pudo crear img/eventos_locales'], JSON_UNESCAPED_UNICODE);
    exit(1);
}

echo json_encode(['ok' => true, 'msg' => 'Eventos locales: banner y mapa listos'], JSON_UNESCAPED_UNICODE);
