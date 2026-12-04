<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';

$pdo->exec('SET NAMES utf8mb4');

$colExists = static function (PDO $pdo, string $column): bool {
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = \'configuracion\' AND COLUMN_NAME = ?'
    );
    $st->execute([$column]);
    return (int) $st->fetchColumn() > 0;
};

$cols = [
    'pub_cooldown_seg' => 'ADD COLUMN `pub_cooldown_seg` int(11) NOT NULL DEFAULT 60',
    'pub_max_por_hora' => 'ADD COLUMN `pub_max_por_hora` int(11) NOT NULL DEFAULT 10',
];

foreach ($cols as $col => $sql) {
    if (!$colExists($pdo, $col)) {
        $pdo->exec('ALTER TABLE `configuracion` ' . $sql);
        echo "Columna configuracion.$col agregada.\n";
    }
}

echo json_encode(['ok' => true, 'msg' => 'Config rate limit publicaciones aplicada'], JSON_UNESCAPED_UNICODE) . "\n";
