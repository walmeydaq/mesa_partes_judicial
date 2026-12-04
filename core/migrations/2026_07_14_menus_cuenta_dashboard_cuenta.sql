-- Renombrar slug mi_cuenta → dashboard_cuenta (panel cuenta)
UPDATE `menus_cuenta`
SET `slug` = 'dashboard_cuenta'
WHERE `slug` = 'mi_cuenta';
