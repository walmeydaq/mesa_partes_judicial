-- Renombra slug del menú de cuenta: mi_catalogo → mis_catalogos
UPDATE `menus_cuenta`
SET `slug` = 'mis_catalogos', `nombre` = 'Mis catálogos'
WHERE `slug` = 'mi_catalogo';
