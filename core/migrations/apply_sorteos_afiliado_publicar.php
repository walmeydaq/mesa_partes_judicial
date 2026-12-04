<?php
declare(strict_types=1);

/**
 * Sorteos publicados por afiliados (estado pendiente/rechazado + vínculo).
 * Idempotente.
 */

require __DIR__ . '/../db.php';

function sorteos_afiliado_col_exists(PDO $pdo, string $table, string $column): bool
{
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
    );
    $st->execute([$table, $column]);
    return (int) $st->fetchColumn() > 0;
}

function sorteos_afiliado_index_exists(PDO $pdo, string $table, string $index): bool
{
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.STATISTICS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?'
    );
    $st->execute([$table, $index]);
    return (int) $st->fetchColumn() > 0;
}

function sorteos_afiliado_estado_tiene_pendiente(PDO $pdo): bool
{
    $st = $pdo->query(
        "SELECT COLUMN_TYPE FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sorteos' AND COLUMN_NAME = 'estado'"
    );
    $type = (string) ($st ? $st->fetchColumn() : '');
    return str_contains($type, 'pendiente');
}

try {
    if (!sorteos_afiliado_estado_tiene_pendiente($pdo)) {
        $pdo->exec(
            "ALTER TABLE `sorteos`
             MODIFY COLUMN `estado` ENUM('pendiente','activo','finalizado','inactivo','rechazado') NOT NULL DEFAULT 'activo'"
        );
    }

    if (!sorteos_afiliado_col_exists($pdo, 'sorteos', 'id_usuario')) {
        $pdo->exec('ALTER TABLE `sorteos` ADD COLUMN `id_usuario` INT UNSIGNED NULL DEFAULT NULL AFTER `fecha_creacion`');
    }
    if (!sorteos_afiliado_col_exists($pdo, 'sorteos', 'id_afiliado')) {
        $pdo->exec('ALTER TABLE `sorteos` ADD COLUMN `id_afiliado` INT UNSIGNED NULL DEFAULT NULL AFTER `id_usuario`');
    }
    if (!sorteos_afiliado_col_exists($pdo, 'sorteos', 'fecha_solicitud')) {
        $pdo->exec('ALTER TABLE `sorteos` ADD COLUMN `fecha_solicitud` DATETIME NULL DEFAULT NULL AFTER `id_afiliado`');
    }
    if (!sorteos_afiliado_col_exists($pdo, 'sorteos', 'fecha_aprobacion')) {
        $pdo->exec('ALTER TABLE `sorteos` ADD COLUMN `fecha_aprobacion` DATETIME NULL DEFAULT NULL AFTER `fecha_solicitud`');
    }
    if (!sorteos_afiliado_col_exists($pdo, 'sorteos', 'id_admin_aprobador')) {
        $pdo->exec('ALTER TABLE `sorteos` ADD COLUMN `id_admin_aprobador` INT UNSIGNED NULL DEFAULT NULL AFTER `fecha_aprobacion`');
    }
    if (!sorteos_afiliado_col_exists($pdo, 'sorteos', 'motivo_rechazo')) {
        $pdo->exec('ALTER TABLE `sorteos` ADD COLUMN `motivo_rechazo` VARCHAR(500) NULL DEFAULT NULL AFTER `id_admin_aprobador`');
    }

    if (!sorteos_afiliado_index_exists($pdo, 'sorteos', 'idx_sorteos_usuario')) {
        $pdo->exec('ALTER TABLE `sorteos` ADD KEY `idx_sorteos_usuario` (`id_usuario`)');
    }
    if (!sorteos_afiliado_index_exists($pdo, 'sorteos', 'idx_sorteos_afiliado')) {
        $pdo->exec('ALTER TABLE `sorteos` ADD KEY `idx_sorteos_afiliado` (`id_afiliado`)');
    }
    if (!sorteos_afiliado_index_exists($pdo, 'sorteos', 'idx_sorteos_estado')) {
        $pdo->exec('ALTER TABLE `sorteos` ADD KEY `idx_sorteos_estado` (`estado`)');
    }

    echo json_encode(['ok' => true, 'msg' => 'Sorteos afiliado publicar OK'], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
