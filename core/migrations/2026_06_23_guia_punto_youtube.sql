-- Enlace de video YouTube por punto turístico
ALTER TABLE `guia_punto`
  ADD COLUMN IF NOT EXISTS `url_youtube` varchar(255) DEFAULT NULL AFTER `url_imagen`;
