-- Enlace YouTube en configuración del sitio (contacto y redes)
ALTER TABLE `configuracion`
  ADD COLUMN `link_youtube` VARCHAR(255) NULL DEFAULT NULL AFTER `link_tiktok`;
