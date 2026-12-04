-- ============================================================
--  MIGRACIÓN: tabla `clientes_direcciones`
--  Fecha    : 2026-05-14
--  Requiere : MariaDB 10.0.2+
--  Objetivo : Almacenar las direcciones de envío del cliente
--             con coordenadas (Google Maps) y referencia ubigeo.
-- ============================================================

START TRANSACTION;

CREATE TABLE IF NOT EXISTS `clientes_direcciones` (
  `id_direccion`     INT AUTO_INCREMENT PRIMARY KEY,
  `id_cliente`       INT NOT NULL,
  `id_departamento`  INT NULL,
  `id_provincia`     INT NULL,
  `id_distrito`      INT NULL,
  `direccion`        VARCHAR(255) NOT NULL,
  `referencia`       VARCHAR(255) NULL,
  `latitud`          DECIMAL(10,8) NULL,
  `longitud`         DECIMAL(11,8) NULL,
  `es_predeterminada` TINYINT(1) NOT NULL DEFAULT 0,
  `estado`           ENUM('activo','inactivo') NOT NULL DEFAULT 'activo',
  `fecha_registro`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY `idx_dir_cliente` (`id_cliente`),
  KEY `idx_dir_pred` (`id_cliente`, `es_predeterminada`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- FK clientes_direcciones -> clientes
SET @fk := (SELECT COUNT(*) FROM information_schema.table_constraints
             WHERE table_schema = DATABASE()
               AND table_name   = 'clientes_direcciones'
               AND constraint_name = 'fk_dir_cliente'
               AND constraint_type = 'FOREIGN KEY');
SET @sql := IF(@fk = 0,
    'ALTER TABLE `clientes_direcciones` ADD CONSTRAINT `fk_dir_cliente` FOREIGN KEY (`id_cliente`) REFERENCES `clientes`(`id_cliente`) ON DELETE CASCADE ON UPDATE CASCADE',
    'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

COMMIT;

-- ============================================================
-- ROLLBACK manual
-- DROP TABLE `clientes_direcciones`;
-- ============================================================
