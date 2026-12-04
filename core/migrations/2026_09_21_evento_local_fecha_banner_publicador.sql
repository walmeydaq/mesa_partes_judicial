-- Fecha del evento, ventana de disponibilidad, banner de publicidad y nombre del publicador
ALTER TABLE `evento_local`
  ADD COLUMN IF NOT EXISTS `fecha_evento` DATETIME DEFAULT NULL AFTER `fecha_fin`,
  ADD COLUMN IF NOT EXISTS `url_banner_publicidad` VARCHAR(255) DEFAULT NULL AFTER `url_imagen`,
  ADD COLUMN IF NOT EXISTS `mostrar_publicador` TINYINT(1) NOT NULL DEFAULT 0 AFTER `id_usuario`;

ALTER TABLE `evento_local_solicitud`
  ADD COLUMN IF NOT EXISTS `fecha_evento` DATETIME DEFAULT NULL AFTER `fecha_fin`,
  ADD COLUMN IF NOT EXISTS `url_banner_publicidad` VARCHAR(255) DEFAULT NULL AFTER `url_imagen`,
  ADD COLUMN IF NOT EXISTS `mostrar_publicador` TINYINT(1) NOT NULL DEFAULT 0 AFTER `id_usuario`;

UPDATE `evento_local`
   SET `fecha_evento` = `fecha_inicio`
 WHERE `fecha_evento` IS NULL AND `fecha_inicio` IS NOT NULL;

UPDATE `evento_local_solicitud`
   SET `fecha_evento` = `fecha_inicio`
 WHERE `fecha_evento` IS NULL AND `fecha_inicio` IS NOT NULL;

-- Eventos ya publicados: mantenerlos visibles hasta que se edite la nueva ventana
UPDATE `evento_local`
   SET `fecha_inicio` = `fecha_registro`
 WHERE `fecha_registro` IS NOT NULL AND `fecha_inicio` > `fecha_registro`;

UPDATE `evento_local`
   SET `fecha_fin` = NULL
 WHERE `fecha_fin` IS NOT NULL AND `fecha_fin` < NOW();
