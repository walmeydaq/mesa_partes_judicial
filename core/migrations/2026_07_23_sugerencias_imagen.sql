-- Imagen opcional adjunta en sugerencias (ruta WebP relativa).
-- Preferir: php core/migrations/apply_sugerencias_imagen.php

ALTER TABLE `sugerencia`
  ADD COLUMN `url_imagen` varchar(255) NOT NULL DEFAULT '' AFTER `mensaje`;
