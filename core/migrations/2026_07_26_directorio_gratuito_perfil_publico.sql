-- Plan Gratuito: habilitar página de perfil público (merge de caracteristicas_json)
-- El apply PHP hace merge seguro; este SQL es referencia documental.
UPDATE `directorio_plan`
   SET `caracteristicas_json` = JSON_SET(
         COALESCE(NULLIF(`caracteristicas_json`, ''), '{}'),
         '$.perfil_publico',
         TRUE
       )
 WHERE `slug` = 'gratuito';
