-- Renombrar slug panel_cuenta → mi_panel (panel cuenta)
UPDATE `menus_cuenta`
SET `slug` = 'mi_panel'
WHERE `slug` = 'panel_cuenta';
