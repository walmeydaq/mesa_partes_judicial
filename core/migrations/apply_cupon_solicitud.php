<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';
date_default_timezone_set('America/Lima');
$pdo->exec('SET NAMES utf8mb4');

function cup_sol_table_exists(PDO $pdo, string $table): bool
{
    $st = $pdo->prepare(
        'SELECT 1 FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? LIMIT 1'
    );
    $st->execute([$table]);
    return (bool) $st->fetchColumn();
}

if (!cup_sol_table_exists($pdo, 'directorio_cupon_solicitud')) {
    $pdo->exec(
        "CREATE TABLE `directorio_cupon_solicitud` (
          `id_solicitud` INT(11) NOT NULL AUTO_INCREMENT,
          `id_usuario` INT(11) NOT NULL,
          `modulo` ENUM('directorio','comunidad') NOT NULL DEFAULT 'directorio',
          `estado` ENUM('pendiente','aprobada','rechazada') NOT NULL DEFAULT 'pendiente',
          `mensaje` VARCHAR(500) DEFAULT NULL,
          `nota_admin` VARCHAR(500) DEFAULT NULL,
          `id_cupon` INT(11) DEFAULT NULL,
          `id_admin` INT(11) DEFAULT NULL,
          `fecha_solicitud` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
          `fecha_resolucion` DATETIME DEFAULT NULL,
          PRIMARY KEY (`id_solicitud`),
          KEY `idx_cupon_sol_usuario_mod_est` (`id_usuario`, `modulo`, `estado`),
          KEY `idx_cupon_sol_estado` (`estado`),
          KEY `idx_cupon_sol_fecha` (`fecha_solicitud`),
          KEY `idx_cupon_sol_cupon` (`id_cupon`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"
    );
    echo "OK: tabla directorio_cupon_solicitud\n";
} else {
    echo "SKIP: directorio_cupon_solicitud ya existe\n";
}

echo "Listo apply_cupon_solicitud\n";
