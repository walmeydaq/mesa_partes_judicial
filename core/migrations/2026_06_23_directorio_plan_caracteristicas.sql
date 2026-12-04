-- Características configurables por plan de afiliado
ALTER TABLE `directorio_plan`
  ADD COLUMN IF NOT EXISTS `caracteristicas_json` TEXT NULL DEFAULT NULL
  AFTER `max_fotos`;

-- Renombrar plan Total → Impacto Total y ajustar límite de galería
UPDATE `directorio_plan`
SET `nombre` = 'Impacto Total',
    `max_fotos` = 10,
    `caracteristicas_json` = '{"logotipo":true,"portada":true,"mapa":true,"galeria":true,"horarios":true,"perfil":true,"ubicacion":true,"datos_principales":true,"datos_contacto":true,"perfil_publico":true}'
WHERE `slug` = 'total';

UPDATE `directorio_plan`
SET `caracteristicas_json` = '{"logotipo":true,"portada":false,"mapa":false,"galeria":false,"horarios":false,"perfil":true,"ubicacion":false,"datos_principales":true,"datos_contacto":true,"perfil_publico":false}'
WHERE `slug` = 'gratuito';

UPDATE `directorio_plan`
SET `caracteristicas_json` = '{"logotipo":true,"portada":true,"mapa":false,"galeria":false,"horarios":true,"perfil":true,"ubicacion":false,"datos_principales":true,"datos_contacto":true,"perfil_publico":true}'
WHERE `slug` = 'basico';
