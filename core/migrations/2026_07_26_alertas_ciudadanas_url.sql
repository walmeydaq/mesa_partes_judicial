-- URL pública amigable: /alertas → /alertas_ciudadanas
UPDATE `menus_portal`
   SET `url` = '/alertas_ciudadanas'
 WHERE `seccion` = 'alertas_ciudadanas'
    OR `url` = '/alertas';
