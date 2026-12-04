<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';
date_default_timezone_set('America/Lima');
$pdo->exec('SET NAMES utf8mb4');

function comu_term_col_type(PDO $pdo, string $table, string $column): ?string
{
    $st = $pdo->prepare(
        'SELECT COLUMN_TYPE FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1'
    );
    $st->execute([$table, $column]);
    $v = $st->fetchColumn();
    return $v !== false ? (string) $v : null;
}

function comu_term_table_exists(PDO $pdo, string $table): bool
{
    $st = $pdo->prepare(
        'SELECT 1 FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? LIMIT 1'
    );
    $st->execute([$table]);
    return (bool) $st->fetchColumn();
}

$type = comu_term_col_type($pdo, 'comunidad_membresia', 'estado');
if ($type === null) {
    echo "No existe comunidad_membresia.estado\n";
    exit(1);
}

if (stripos($type, "'terminado'") === false) {
    $pdo->exec(
        "ALTER TABLE comunidad_membresia
         MODIFY COLUMN estado ENUM('pendiente','activo','vencido','terminado','cancelado') NOT NULL DEFAULT 'pendiente'"
    );
    echo "OK: enum estado + terminado\n";
} else {
    echo "Skip: enum ya incluye terminado\n";
}

if (!comu_term_table_exists($pdo, 'comunidad_membresia_historial')) {
    $pdo->exec(
        "CREATE TABLE `comunidad_membresia_historial` (
          `id_historial` INT UNSIGNED NOT NULL AUTO_INCREMENT,
          `id_usuario` BIGINT(20) UNSIGNED NOT NULL,
          `periodo` ENUM('mensual','anual') DEFAULT NULL,
          `fecha_inicio` DATE DEFAULT NULL,
          `fecha_fin` DATE DEFAULT NULL,
          `fecha_cierre` DATE NOT NULL,
          `estado` ENUM('vencido','terminado') NOT NULL,
          `motivo` VARCHAR(255) DEFAULT NULL,
          `id_admin` BIGINT(20) UNSIGNED DEFAULT NULL,
          `id_pago` BIGINT(20) UNSIGNED DEFAULT NULL,
          `fecha_registro` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (`id_historial`),
          KEY `idx_comu_hist_usuario` (`id_usuario`),
          KEY `idx_comu_hist_estado` (`estado`, `fecha_cierre`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
    echo "OK: comunidad_membresia_historial\n";
} else {
    echo "Skip: comunidad_membresia_historial ya existe\n";
}

require_once dirname(__DIR__, 2) . '/includes/comunidad_helper.php';
$n = comunidad_procesar_membresias_vencidas($pdo);
echo "OK: membresías vencidas procesadas={$n}\n";
