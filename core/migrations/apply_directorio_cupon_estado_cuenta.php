<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';
date_default_timezone_set('America/Lima');
$pdo->exec('SET NAMES utf8mb4');

/**
 * @return bool true si se agregó la columna
 */
function apply_add_column_if_missing(PDO $pdo, string $table, string $column, string $definition): bool
{
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.COLUMNS
          WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
    );
    $st->execute([$table, $column]);
    if ((int) $st->fetchColumn() > 0) {
        return false;
    }
    $pdo->exec("ALTER TABLE `{$table}` ADD COLUMN {$definition}");
    return true;
}

try {
    $log = [];

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS `directorio_cupon` (
          `id_cupon` INT(11) NOT NULL AUTO_INCREMENT,
          `codigo` CHAR(6) NOT NULL,
          `tipo_descuento` ENUM('porcentaje','monto_fijo') NOT NULL DEFAULT 'porcentaje',
          `valor` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
          `fecha_inicio` DATE DEFAULT NULL,
          `fecha_fin` DATE DEFAULT NULL,
          `usos_max` INT(11) DEFAULT NULL COMMENT 'NULL = ilimitado',
          `usos_actuales` INT(11) NOT NULL DEFAULT 0,
          `estado` ENUM('activo','inactivo') NOT NULL DEFAULT 'activo',
          `lote` VARCHAR(40) DEFAULT NULL,
          `fecha_creacion` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (`id_cupon`),
          UNIQUE KEY `uk_directorio_cupon_codigo` (`codigo`),
          KEY `idx_directorio_cupon_estado` (`estado`),
          KEY `idx_directorio_cupon_lote` (`lote`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"
    );
    $log[] = 'tabla directorio_cupon OK';

    $colsSuscrip = [
        'precio_lista' => "`precio_lista` DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER `periodo_facturacion`",
        'descuento' => "`descuento` DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER `precio_lista`",
        'importe_cobrar' => "`importe_cobrar` DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER `descuento`",
        'id_cupon' => "`id_cupon` INT(11) DEFAULT NULL AFTER `importe_cobrar`",
    ];
    foreach ($colsSuscrip as $col => $def) {
        if (apply_add_column_if_missing($pdo, 'directorio_suscripcion', $col, $def)) {
            $log[] = "directorio_suscripcion.{$col} agregada";
        }
    }

    $colsVentas = [
        'id_afiliado' => "`id_afiliado` INT(11) DEFAULT NULL AFTER `id_cliente`",
        'id_suscripcion' => "`id_suscripcion` INT(11) DEFAULT NULL AFTER `id_afiliado`",
    ];
    foreach ($colsVentas as $col => $def) {
        if (apply_add_column_if_missing($pdo, 'ventas', $col, $def)) {
            $log[] = "ventas.{$col} agregada";
        }
    }

    $hasIdxAf = (int) $pdo->query(
        "SELECT COUNT(*) FROM information_schema.STATISTICS
          WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'ventas' AND INDEX_NAME = 'idx_ventas_afiliado'"
    )->fetchColumn();
    if ($hasIdxAf === 0) {
        $pdo->exec('ALTER TABLE `ventas` ADD KEY `idx_ventas_afiliado` (`id_afiliado`)');
        $log[] = 'idx_ventas_afiliado agregada';
    }

    $hasIdxSus = (int) $pdo->query(
        "SELECT COUNT(*) FROM information_schema.STATISTICS
          WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'ventas' AND INDEX_NAME = 'idx_ventas_suscripcion'"
    )->fetchColumn();
    if ($hasIdxSus === 0) {
        $pdo->exec('ALTER TABLE `ventas` ADD KEY `idx_ventas_suscripcion` (`id_suscripcion`)');
        $log[] = 'idx_ventas_suscripcion agregada';
    }

    echo json_encode(['ok' => true, 'msg' => 'Migración aplicada', 'log' => $log], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
