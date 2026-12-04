-- Enlace X (antes Twitter) en configuracion del sitio.

ALTER TABLE `configuracion`
  ADD COLUMN `link_x` VARCHAR(255) NULL DEFAULT NULL AFTER `link_youtube`;
