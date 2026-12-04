-- URL canónica del sitio (canonical, sitemap, enlaces en correos).
ALTER TABLE `configuracion`
  ADD COLUMN `url_web` VARCHAR(255) NULL DEFAULT NULL AFTER `descripcion_web`;
