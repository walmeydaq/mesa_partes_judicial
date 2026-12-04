-- Vista Google Maps 360° / Street View por punto de la guía turística
ALTER TABLE `guia_punto`
  ADD COLUMN IF NOT EXISTS `url_maps_360` varchar(1024) DEFAULT NULL AFTER `url_youtube`;
