<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';

date_default_timezone_set('America/Lima');
$pdo->exec('SET NAMES utf8mb4');

$col = $pdo->query("SHOW COLUMNS FROM comunidad_membresia LIKE 'estado'")->fetch(PDO::FETCH_ASSOC);
if (!$col) {
    echo "No existe la tabla/columna comunidad_membresia.estado; nada que hacer.\n";
    exit(0);
}

$type = (string) ($col['Type'] ?? '');
if (stripos($type, "'pendiente'") !== false) {
    echo "El enum estado ya incluye 'pendiente'.\n";
    exit(0);
}

$pdo->exec(
    "ALTER TABLE comunidad_membresia
     MODIFY COLUMN estado ENUM('pendiente','activo','vencido','cancelado') NOT NULL DEFAULT 'pendiente'"
);

echo "enum comunidad_membresia.estado actualizado con 'pendiente'.\n";
