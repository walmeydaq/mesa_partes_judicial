-- Sorteos publicados por afiliados: estado pendiente/rechazado + vínculo usuario/afiliado
SET @db := DATABASE();

SET @sql := IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'sorteos' AND COLUMN_NAME = 'estado'
       AND COLUMN_TYPE LIKE '%pendiente%') = 0,
    "ALTER TABLE `sorteos` MODIFY COLUMN `estado` ENUM('pendiente','activo','finalizado','inactivo','rechazado') NOT NULL DEFAULT 'activo'",
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'sorteos' AND COLUMN_NAME = 'id_usuario') = 0,
    'ALTER TABLE `sorteos` ADD COLUMN `id_usuario` INT UNSIGNED NULL DEFAULT NULL AFTER `fecha_creacion`',
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'sorteos' AND COLUMN_NAME = 'id_afiliado') = 0,
    'ALTER TABLE `sorteos` ADD COLUMN `id_afiliado` INT UNSIGNED NULL DEFAULT NULL AFTER `id_usuario`',
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'sorteos' AND COLUMN_NAME = 'fecha_solicitud') = 0,
    'ALTER TABLE `sorteos` ADD COLUMN `fecha_solicitud` DATETIME NULL DEFAULT NULL AFTER `id_afiliado`',
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'sorteos' AND COLUMN_NAME = 'fecha_aprobacion') = 0,
    'ALTER TABLE `sorteos` ADD COLUMN `fecha_aprobacion` DATETIME NULL DEFAULT NULL AFTER `fecha_solicitud`',
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'sorteos' AND COLUMN_NAME = 'id_admin_aprobador') = 0,
    'ALTER TABLE `sorteos` ADD COLUMN `id_admin_aprobador` INT UNSIGNED NULL DEFAULT NULL AFTER `fecha_aprobacion`',
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'sorteos' AND COLUMN_NAME = 'motivo_rechazo') = 0,
    'ALTER TABLE `sorteos` ADD COLUMN `motivo_rechazo` VARCHAR(500) NULL DEFAULT NULL AFTER `id_admin_aprobador`',
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'sorteos' AND INDEX_NAME = 'idx_sorteos_usuario') = 0,
    'ALTER TABLE `sorteos` ADD KEY `idx_sorteos_usuario` (`id_usuario`)',
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'sorteos' AND INDEX_NAME = 'idx_sorteos_afiliado') = 0,
    'ALTER TABLE `sorteos` ADD KEY `idx_sorteos_afiliado` (`id_afiliado`)',
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
    (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'sorteos' AND INDEX_NAME = 'idx_sorteos_estado') = 0,
    'ALTER TABLE `sorteos` ADD KEY `idx_sorteos_estado` (`estado`)',
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
