<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';

$pdo->exec("SET NAMES utf8mb4");

$colExists = (int) $pdo->query(
    "SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME = 'directorio_publicacion'
       AND COLUMN_NAME = 'tipo_autor'"
)->fetchColumn();

if ($colExists === 0) {
    $pdo->exec(
        "ALTER TABLE `directorio_publicacion`
         ADD COLUMN `tipo_autor` enum('usuario','afiliado') NOT NULL DEFAULT 'afiliado' AFTER `id_usuario`"
    );
    echo "Columna tipo_autor agregada.\n";
} else {
    echo "Columna tipo_autor ya existe.\n";
}

$nullable = $pdo->query(
    "SELECT IS_NULLABLE FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME = 'directorio_publicacion'
       AND COLUMN_NAME = 'id_afiliado'
     LIMIT 1"
)->fetchColumn();

if ($nullable !== 'YES') {
    $pdo->exec(
        'ALTER TABLE `directorio_publicacion`
         MODIFY COLUMN `id_afiliado` int(11) NULL DEFAULT NULL'
    );
    echo "Columna id_afiliado ahora permite NULL.\n";
} else {
    echo "id_afiliado ya es nullable.\n";
}

echo "Migración tipo_autor completada.\n";
