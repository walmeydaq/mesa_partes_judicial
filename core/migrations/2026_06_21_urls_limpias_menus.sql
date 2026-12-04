-- URLs limpias (slugs) para menús del portal y admin
START TRANSACTION;

UPDATE menus_portal SET url = '/directorio' WHERE url IN ('directorio.php', '/directorio.php');
UPDATE menus_portal SET url = '/guia_turistica' WHERE url IN ('guia_turistica.php', '/guia_turistica.php');
UPDATE menus_portal SET url = '/eventos' WHERE url IN ('eventos_locales.php', '/eventos_locales.php');
UPDATE menus_portal SET url = '/historia_chincha' WHERE url IN ('historia_chincha.php', '/historia_chincha.php');
UPDATE menus_portal SET url = '/afiliate' WHERE url IN ('suscribe_afiliado.php', '/suscribe_afiliado.php');
UPDATE menus_portal SET url = '/comunidad' WHERE url IN ('comunidad.php', '/comunidad.php');
UPDATE menus_portal SET url = '/noticias' WHERE url IN ('noticias.php', '/noticias.php');
UPDATE menus_portal SET url = '/contacto' WHERE url IN ('contacto.php', '/contacto.php');
UPDATE menus_portal SET url = '/' WHERE url IN ('index.php', '/index.php');

-- ROLLBACK (manual): restaurar desde backup de menus_portal
