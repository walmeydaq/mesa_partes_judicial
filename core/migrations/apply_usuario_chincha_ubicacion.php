<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';

$pdo->exec('SET NAMES utf8mb4');

$cols = [
    'naciste_chincha' => "ADD COLUMN `naciste_chincha` tinyint(1) DEFAULT NULL AFTER `fecha_nacimiento`",
    'vives_chincha' => "ADD COLUMN `vives_chincha` tinyint(1) DEFAULT NULL AFTER `naciste_chincha`",
    'id_distrito' => "ADD COLUMN `id_distrito` int(11) DEFAULT NULL AFTER `vives_chincha`",
];

foreach ($cols as $name => $ddl) {
    $st = $pdo->prepare(
        "SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = 'usuario'
           AND COLUMN_NAME = :c"
    );
    $st->execute([':c' => $name]);
    if ((int) $st->fetchColumn() > 0) {
        echo "Columna {$name} ya existe.\n";
        continue;
    }
    $pdo->exec('ALTER TABLE `usuario` ' . $ddl);
    echo "Columna {$name} agregada.\n";
}

echo "OK usuario chincha ubicacion.\n";
