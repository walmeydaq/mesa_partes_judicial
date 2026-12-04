-- Icono Mi Panel: cuadrícula 2×2 (estilo dashboard)
UPDATE `menus_cuenta`
SET `icono` = 'fa-border-all'
WHERE `slug` = 'mi_panel'
  AND (`icono` IS NULL OR `icono` <> 'fa-border-all');
