-- Responsable del tratamiento / canales ARCO (configuración)
-- Aplicar vía: core/migrations/apply_configuracion_privacidad_responsable.php

ALTER TABLE `configuracion`
  ADD COLUMN IF NOT EXISTS `privacidad_razon_social` VARCHAR(255) NULL DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `privacidad_ruc` VARCHAR(20) NULL DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `privacidad_domicilio` VARCHAR(500) NULL DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `privacidad_distrito` VARCHAR(120) NULL DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `privacidad_provincia` VARCHAR(120) NULL DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `privacidad_departamento` VARCHAR(120) NULL DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `privacidad_correo_arco` VARCHAR(255) NULL DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `privacidad_telefono_arco` VARCHAR(40) NULL DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `privacidad_plazo_arco_dias` INT UNSIGNED NOT NULL DEFAULT 10,
  ADD COLUMN IF NOT EXISTS `privacidad_encargados` TEXT NULL,
  ADD COLUMN IF NOT EXISTS `privacidad_transferencias` TEXT NULL;
