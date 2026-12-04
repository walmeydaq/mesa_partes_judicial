-- Cupón restringido a un módulo: directorio | comunidad
-- Fecha: 2026-09-13

ALTER TABLE `directorio_cupon`
  ADD COLUMN `modulo` ENUM('directorio','comunidad') NOT NULL DEFAULT 'directorio'
    COMMENT 'Módulo donde puede usarse el cupón'
    AFTER `estado`,
  ADD KEY `idx_directorio_cupon_modulo` (`modulo`);
