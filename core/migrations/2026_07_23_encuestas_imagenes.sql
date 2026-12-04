-- Imágenes opcionales en encuesta (portada) y encuesta_pregunta.
-- Preferir: php core/migrations/apply_encuestas_imagenes.php

ALTER TABLE `encuesta`
  ADD COLUMN `url_imagen` varchar(255) NOT NULL DEFAULT '' AFTER `descripcion`;

ALTER TABLE `encuesta_pregunta`
  ADD COLUMN `url_imagen` varchar(255) NOT NULL DEFAULT '' AFTER `enunciado`;
