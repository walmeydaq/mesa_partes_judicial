-- Renombrar slug dashboard_cuenta → panel_cuenta (panel cuenta)
UPDATE `menus_cuenta`
SET `slug` = 'panel_cuenta'
WHERE `slug` = 'dashboard_cuenta';
