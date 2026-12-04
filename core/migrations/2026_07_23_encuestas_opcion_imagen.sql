-- Imagen opcional en opciones de respuesta de encuestas.
-- Preferir: php core/migrations/apply_encuestas_opcion_imagen.php

ALTER TABLE `encuesta_opcion`
  ADD COLUMN `url_imagen` varchar(255) NOT NULL DEFAULT '' AFTER `texto`;
