-- ============================================================
--  MIGRACION: Extension del modulo `repartidores`
--  Fecha    : 2026-05-13
--  Requiere : MariaDB 10.0.2+ (idempotente vía information_schema)
--  Objetivo :
--    1) Agregar columna porcentaje_comision DECIMAL(5,2) NOT NULL DEFAULT 0.00
--    2) Agregar columna foto_personal VARCHAR(512) NULL
--    3) Agregar columna foto_licencia VARCHAR(512) NULL
--    4) Ampliar estado ENUM: agregar 'en_proceso'
--    5) Crear tabla repartidores_fotos_vehiculo (galeria del vehiculo)
--    6) Agregar FK con ON DELETE CASCADE para limpieza atomica
-- ============================================================

START TRANSACTION;

-- ----- 1) porcentaje_comision -----
SET @col := (SELECT COUNT(*) FROM information_schema.columns
              WHERE table_schema = DATABASE()
                AND table_name   = 'repartidores'
                AND column_name  = 'porcentaje_comision');
SET @sql := IF(@col = 0,
    'ALTER TABLE `repartidores` ADD COLUMN `porcentaje_comision` DECIMAL(5,2) NOT NULL DEFAULT 0.00 AFTER `placa`',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ----- 2) foto_personal -----
SET @col := (SELECT COUNT(*) FROM information_schema.columns
              WHERE table_schema = DATABASE()
                AND table_name   = 'repartidores'
                AND column_name  = 'foto_personal');
SET @sql := IF(@col = 0,
    'ALTER TABLE `repartidores` ADD COLUMN `foto_personal` VARCHAR(512) NULL',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ----- 3) foto_licencia -----
SET @col := (SELECT COUNT(*) FROM information_schema.columns
              WHERE table_schema = DATABASE()
                AND table_name   = 'repartidores'
                AND column_name  = 'foto_licencia');
SET @sql := IF(@col = 0,
    'ALTER TABLE `repartidores` ADD COLUMN `foto_licencia` VARCHAR(512) NULL',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ----- 4) estado ENUM con 'en_proceso' -----
SET @tipo := (SELECT COLUMN_TYPE FROM information_schema.columns
               WHERE table_schema = DATABASE()
                 AND table_name   = 'repartidores'
                 AND column_name  = 'estado');
SET @sql := IF(@tipo IS NOT NULL AND @tipo NOT LIKE '%en_proceso%',
    'ALTER TABLE `repartidores` MODIFY COLUMN `estado` ENUM(''activo'',''inactivo'',''en_proceso'') NOT NULL DEFAULT ''activo''',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ----- 5) Tabla galeria de fotos del vehiculo -----
CREATE TABLE IF NOT EXISTS `repartidores_fotos_vehiculo` (
  `id_foto`        INT AUTO_INCREMENT PRIMARY KEY,
  `id_repartidor`  INT NOT NULL,
  `url_imagen`     VARCHAR(512) NOT NULL,
  `orden`          INT NOT NULL DEFAULT 0,
  `fecha_registro` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY `idx_repfotos_rep` (`id_repartidor`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ----- 6) FK repartidores_fotos_vehiculo -> repartidores -----
SET @fk := (SELECT COUNT(*) FROM information_schema.table_constraints
             WHERE table_schema = DATABASE()
               AND table_name   = 'repartidores_fotos_vehiculo'
               AND constraint_name = 'fk_repfotos_rep'
               AND constraint_type = 'FOREIGN KEY');
SET @sql := IF(@fk = 0,
    'ALTER TABLE `repartidores_fotos_vehiculo` ADD CONSTRAINT `fk_repfotos_rep` FOREIGN KEY (`id_repartidor`) REFERENCES `repartidores`(`id_repartidor`) ON DELETE CASCADE ON UPDATE CASCADE',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

COMMIT;
