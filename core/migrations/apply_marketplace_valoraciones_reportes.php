<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';

date_default_timezone_set('America/Lima');
$pdo->exec('SET NAMES utf8mb4');

function mp_vr_table_exists(PDO $pdo, string $table): bool
{
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.tables
         WHERE table_schema = DATABASE() AND table_name = ?'
    );
    $st->execute([$table]);

    return (int) $st->fetchColumn() > 0;
}

try {
    if (!mp_vr_table_exists($pdo, 'marketplace_vendedor_valoracion')) {
        $pdo->exec(
            "CREATE TABLE `marketplace_vendedor_valoracion` (
              `id_valoracion` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
              `id_vendedor` BIGINT(20) UNSIGNED NOT NULL,
              `id_usuario` BIGINT(20) UNSIGNED NOT NULL,
              `id_producto` BIGINT UNSIGNED DEFAULT NULL,
              `puntuacion` TINYINT UNSIGNED NOT NULL,
              `comentario` TEXT DEFAULT NULL,
              `estado` ENUM('activo','oculto') NOT NULL DEFAULT 'activo',
              `fecha_valoracion` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id_valoracion`),
              UNIQUE KEY `uk_mp_val_vendedor_usuario` (`id_vendedor`, `id_usuario`),
              KEY `idx_mp_val_vendedor_estado` (`id_vendedor`, `estado`),
              KEY `idx_mp_val_estado_fecha` (`estado`, `fecha_valoracion`),
              KEY `idx_mp_val_producto` (`id_producto`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
        echo "Tabla marketplace_vendedor_valoracion creada.\n";
    } else {
        echo "Tabla marketplace_vendedor_valoracion ya existe.\n";
    }

    if (!mp_vr_table_exists($pdo, 'marketplace_vendedor_reporte')) {
        $pdo->exec(
            "CREATE TABLE `marketplace_vendedor_reporte` (
              `id_reporte` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
              `id_vendedor` BIGINT(20) UNSIGNED NOT NULL,
              `id_usuario` BIGINT(20) UNSIGNED NOT NULL,
              `id_producto` BIGINT UNSIGNED DEFAULT NULL,
              `motivo` ENUM('spam','engaño','contenido_inapropiado','estafa','otro') NOT NULL DEFAULT 'otro',
              `comentario` VARCHAR(500) DEFAULT NULL,
              `estado` ENUM('pendiente','revisado') NOT NULL DEFAULT 'pendiente',
              `fecha_reporte` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
              `fecha_revision` DATETIME DEFAULT NULL,
              PRIMARY KEY (`id_reporte`),
              UNIQUE KEY `uk_mp_rep_vendedor_usuario` (`id_vendedor`, `id_usuario`),
              KEY `idx_mp_rep_estado` (`estado`, `fecha_reporte`),
              KEY `idx_mp_rep_vendedor` (`id_vendedor`),
              KEY `idx_mp_rep_producto` (`id_producto`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
        echo "Tabla marketplace_vendedor_reporte creada.\n";
    } else {
        echo "Tabla marketplace_vendedor_reporte ya existe.\n";
    }

    echo "OK marketplace valoraciones/reportes.\n";
} catch (Throwable $e) {
    error_log('apply_marketplace_valoraciones_reportes: ' . $e->getMessage());
    fwrite(STDERR, 'Error: ' . $e->getMessage() . "\n");
    exit(1);
}
