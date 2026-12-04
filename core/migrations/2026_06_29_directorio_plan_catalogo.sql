-- Plan feature: catálogo de afiliado
-- Actualiza JSON de planes existentes agregando clave catalogo

UPDATE `directorio_plan`
SET `caracteristicas_json` = JSON_SET(
    COALESCE(NULLIF(`caracteristicas_json`, ''), '{}'),
    '$.catalogo',
    true
)
WHERE `slug` <> 'gratuito'
  AND (`caracteristicas_json` IS NULL OR JSON_EXTRACT(`caracteristicas_json`, '$.catalogo') IS NULL);

UPDATE `directorio_plan`
SET `caracteristicas_json` = JSON_SET(
    COALESCE(NULLIF(`caracteristicas_json`, ''), '{}'),
    '$.catalogo',
    false
)
WHERE `slug` = 'gratuito'
  AND (`caracteristicas_json` IS NULL OR JSON_EXTRACT(`caracteristicas_json`, '$.catalogo') IS NULL);
