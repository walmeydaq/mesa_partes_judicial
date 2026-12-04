-- Banner WebP y coordenadas de mapa para eventos locales (solicitud + publicados)
ALTER TABLE `evento_local`
  ADD COLUMN IF NOT EXISTS `latitud` DECIMAL(10,7) DEFAULT NULL AFTER `lugar`,
  ADD COLUMN IF NOT EXISTS `longitud` DECIMAL(10,7) DEFAULT NULL AFTER `latitud`;

ALTER TABLE `evento_local_solicitud`
  ADD COLUMN IF NOT EXISTS `url_imagen` VARCHAR(255) DEFAULT NULL AFTER `lugar`,
  ADD COLUMN IF NOT EXISTS `latitud` DECIMAL(10,7) DEFAULT NULL AFTER `url_imagen`,
  ADD COLUMN IF NOT EXISTS `longitud` DECIMAL(10,7) DEFAULT NULL AFTER `latitud`;
