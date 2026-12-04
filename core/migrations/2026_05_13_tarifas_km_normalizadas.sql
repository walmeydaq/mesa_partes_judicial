-- ============================================================
--  MIGRACIÓN: tarifas_km normalizadas + catálogo `vehiculos`
--  Fecha    : 2026-05-13
--  Requiere : MariaDB 10.0.2+  (soporta ADD/DROP ... IF (NOT) EXISTS)
--             En MySQL 8 sustituir esas cláusulas por bloques manuales.
--  Notas    :
--   - El script es idempotente: se puede ejecutar varias veces sin error.
--   - NO borra datos de tarifas; solo cambia estructura. Los precios se
--     conservan en `precio_rango`.
--   - Si tu tabla `tarifas_kilometraje` solo tenía un set de rangos para
--     `moto`, al terminar quedará con esos mismos rangos asignados al
--     envío "Estándar" (id_envio_tipo = 2). Para añadir Flash/Eco-Ahorro
--     usa la sección opcional al final.
-- ============================================================

START TRANSACTION;

-- ------------------------------------------------------------
-- 1. Catálogo `vehiculos`
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `vehiculos` (
  `id_vehiculo` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(50) NOT NULL,
  `slug` varchar(30) NOT NULL,
  `descripcion` varchar(255) DEFAULT NULL,
  `estado` enum('activo','inactivo') DEFAULT 'activo',
  `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_vehiculo`),
  UNIQUE KEY `uq_vehiculos_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT IGNORE INTO `vehiculos` (`id_vehiculo`, `nombre`, `slug`, `descripcion`, `estado`) VALUES
(1, 'Moto',      'moto',      'Motocicleta de reparto',            'activo'),
(2, 'Bicicleta', 'bicicleta', 'Bicicleta para entregas cortas',    'activo'),
(3, 'Auto',      'auto',      'Automóvil para envíos generales',   'activo'),
(4, 'Furgoneta', 'furgoneta', 'Furgoneta para cargas medianas',    'activo'),
(5, 'Mototaxi',  'mototaxi',  'Mototaxi para zonas urbanas',       'activo');

-- ------------------------------------------------------------
-- 2. Tabla `repartidores`: enum tipo_vehiculo -> FK id_vehiculo
-- ------------------------------------------------------------
ALTER TABLE `repartidores`
  ADD COLUMN IF NOT EXISTS `id_vehiculo` int(11) NOT NULL DEFAULT 1 AFTER `id_usuario`;

SET @col := (SELECT COUNT(*) FROM information_schema.columns
              WHERE table_schema = DATABASE()
                AND table_name   = 'repartidores'
                AND column_name  = 'tipo_vehiculo');
SET @sql := IF(@col > 0,
  'UPDATE `repartidores` SET `id_vehiculo` = CASE `tipo_vehiculo`
        WHEN ''moto''      THEN 1
        WHEN ''bicicleta'' THEN 2
        WHEN ''auto''      THEN 3
        WHEN ''furgoneta'' THEN 4
        WHEN ''mototaxi''  THEN 5
        ELSE 1 END',
  'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

ALTER TABLE `repartidores`
  DROP COLUMN IF EXISTS `tipo_vehiculo`;

-- ------------------------------------------------------------
-- 3. Tabla `tarifas_kilometraje`: nueva estructura
-- ------------------------------------------------------------
ALTER TABLE `tarifas_kilometraje`
  ADD COLUMN IF NOT EXISTS `id_vehiculo`   int(11) NOT NULL DEFAULT 1 AFTER `id_tarifa_km`,
  ADD COLUMN IF NOT EXISTS `id_envio_tipo` int(11) NOT NULL DEFAULT 2 AFTER `id_vehiculo`;

-- Si todavía existía `tipo_vehiculo`, mapear su valor al id correspondiente.
SET @col := (SELECT COUNT(*) FROM information_schema.columns
              WHERE table_schema = DATABASE()
                AND table_name   = 'tarifas_kilometraje'
                AND column_name  = 'tipo_vehiculo');
SET @sql := IF(@col > 0,
  'UPDATE `tarifas_kilometraje` SET `id_vehiculo` = CASE `tipo_vehiculo`
        WHEN ''moto''      THEN 1
        WHEN ''bicicleta'' THEN 2
        WHEN ''auto''      THEN 3
        WHEN ''furgoneta'' THEN 4
        WHEN ''mototaxi''  THEN 5
        ELSE 1 END',
  'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Quitar columnas legacy (enum y precios por tipo, si existían).
ALTER TABLE `tarifas_kilometraje`
  DROP COLUMN IF EXISTS `tipo_vehiculo`,
  DROP COLUMN IF EXISTS `precio_flash`,
  DROP COLUMN IF EXISTS `precio_estandar`,
  DROP COLUMN IF EXISTS `precio_economico`;

-- ------------------------------------------------------------
-- 4. Índices auxiliares
-- ------------------------------------------------------------
ALTER TABLE `repartidores`
  ADD INDEX IF NOT EXISTS `fk_repartidor_vehiculo` (`id_vehiculo`);

ALTER TABLE `tarifas_kilometraje`
  ADD INDEX IF NOT EXISTS `fk_tarifa_vehiculo`  (`id_vehiculo`),
  ADD INDEX IF NOT EXISTS `fk_tarifa_envio`    (`id_envio_tipo`),
  ADD INDEX IF NOT EXISTS `idx_tarifa_busqueda` (`id_vehiculo`,`id_envio_tipo`,`km_desde`,`km_hasta`);

-- ------------------------------------------------------------
-- 5. Foreign Keys (idempotentes para MariaDB 10.4+)
--    MariaDB 10.4 no soporta `ADD CONSTRAINT IF NOT EXISTS` con FK.
--    Usamos PREPARE/EXECUTE consultando information_schema.
-- ------------------------------------------------------------
SET @fk := (SELECT COUNT(*) FROM information_schema.table_constraints
             WHERE table_schema = DATABASE()
               AND table_name   = 'repartidores'
               AND constraint_name = 'fk_repartidor_vehiculo');
SET @sql := IF(@fk = 0,
  'ALTER TABLE `repartidores` ADD CONSTRAINT `fk_repartidor_vehiculo` FOREIGN KEY (`id_vehiculo`) REFERENCES `vehiculos` (`id_vehiculo`)',
  'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @fk := (SELECT COUNT(*) FROM information_schema.table_constraints
             WHERE table_schema = DATABASE()
               AND table_name   = 'tarifas_kilometraje'
               AND constraint_name = 'fk_tarifa_vehiculo');
SET @sql := IF(@fk = 0,
  'ALTER TABLE `tarifas_kilometraje` ADD CONSTRAINT `fk_tarifa_vehiculo` FOREIGN KEY (`id_vehiculo`) REFERENCES `vehiculos` (`id_vehiculo`)',
  'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @fk := (SELECT COUNT(*) FROM information_schema.table_constraints
             WHERE table_schema = DATABASE()
               AND table_name   = 'tarifas_kilometraje'
               AND constraint_name = 'fk_tarifa_envio');
SET @sql := IF(@fk = 0,
  'ALTER TABLE `tarifas_kilometraje` ADD CONSTRAINT `fk_tarifa_envio` FOREIGN KEY (`id_envio_tipo`) REFERENCES `envio_tipos` (`id_envio_tipo`)',
  'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

COMMIT;

-- ============================================================
-- (OPCIONAL) Replicar rangos existentes a los 3 tipos de envío
-- ------------------------------------------------------------
-- Útil SOLO si tu BD venía con un set de tarifas para `moto` (id_envio_tipo
-- ahora = 2 = Estándar) y quieres dejar también un set para Flash (1) y
-- Eco-Ahorro (3). Si ya cargaste las 27 filas manualmente, NO ejecutes esta
-- sección. Los precios por defecto: Flash = 15% más caro, Eco = 10% más barato.
-- Descoméntala para usarla.
-- ============================================================
--
-- START TRANSACTION;
--
-- INSERT INTO `tarifas_kilometraje` (id_vehiculo, id_envio_tipo, km_desde, km_hasta, precio_rango, estado, fecha_registro)
-- SELECT t.id_vehiculo, 1 AS id_envio_tipo, t.km_desde, t.km_hasta,
--        ROUND(t.precio_rango * 1.15, 2) AS precio_rango,
--        t.estado, current_timestamp()
--   FROM `tarifas_kilometraje` t
--  WHERE t.id_envio_tipo = 2
--    AND NOT EXISTS (
--          SELECT 1 FROM `tarifas_kilometraje` x
--           WHERE x.id_vehiculo   = t.id_vehiculo
--             AND x.id_envio_tipo = 1
--             AND x.km_desde      = t.km_desde
--             AND x.km_hasta      = t.km_hasta
--        );
--
-- INSERT INTO `tarifas_kilometraje` (id_vehiculo, id_envio_tipo, km_desde, km_hasta, precio_rango, estado, fecha_registro)
-- SELECT t.id_vehiculo, 3 AS id_envio_tipo, t.km_desde, t.km_hasta,
--        ROUND(t.precio_rango * 0.90, 2) AS precio_rango,
--        t.estado, current_timestamp()
--   FROM `tarifas_kilometraje` t
--  WHERE t.id_envio_tipo = 2
--    AND NOT EXISTS (
--          SELECT 1 FROM `tarifas_kilometraje` x
--           WHERE x.id_vehiculo   = t.id_vehiculo
--             AND x.id_envio_tipo = 3
--             AND x.km_desde      = t.km_desde
--             AND x.km_hasta      = t.km_hasta
--        );
--
-- COMMIT;

-- ============================================================
-- ROLLBACK manual (referencia, NO se ejecuta automáticamente)
-- ------------------------------------------------------------
-- Si necesitas revertir esta migración:
--   ALTER TABLE `repartidores` DROP FOREIGN KEY `fk_repartidor_vehiculo`;
--   ALTER TABLE `repartidores` ADD COLUMN `tipo_vehiculo`
--     enum('moto','bicicleta','auto','furgoneta','mototaxi') DEFAULT 'moto' AFTER `id_usuario`;
--   UPDATE `repartidores` SET `tipo_vehiculo` =
--     CASE `id_vehiculo` WHEN 1 THEN 'moto' WHEN 2 THEN 'bicicleta'
--                        WHEN 3 THEN 'auto' WHEN 4 THEN 'furgoneta'
--                        WHEN 5 THEN 'mototaxi' END;
--   ALTER TABLE `repartidores` DROP COLUMN `id_vehiculo`;
--
--   ALTER TABLE `tarifas_kilometraje`
--     DROP FOREIGN KEY `fk_tarifa_vehiculo`,
--     DROP FOREIGN KEY `fk_tarifa_envio`,
--     DROP COLUMN `id_envio_tipo`,
--     ADD COLUMN `tipo_vehiculo`
--       enum('moto','bicicleta','auto','furgoneta','mototaxi') NOT NULL AFTER `id_tarifa_km`;
--   UPDATE `tarifas_kilometraje` SET `tipo_vehiculo` =
--     CASE `id_vehiculo` WHEN 1 THEN 'moto' WHEN 2 THEN 'bicicleta'
--                        WHEN 3 THEN 'auto' WHEN 4 THEN 'furgoneta'
--                        WHEN 5 THEN 'mototaxi' END;
--   ALTER TABLE `tarifas_kilometraje` DROP COLUMN `id_vehiculo`;
--   DROP TABLE `vehiculos`;
-- ============================================================
