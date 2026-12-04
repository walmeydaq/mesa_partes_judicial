-- ============================================================================
--  MIGRACIÓN: renombrar menús admin Crédito → Monedero
--  Fecha   : 2026-06-07
--  Motivo  : Cambio de terminología visible al usuario/admin
-- ============================================================================

UPDATE `menus_admin`
   SET `nombre` = 'Recargas de monedero'
 WHERE `current_page` = 'credito_recargas'
   AND `nombre` IN ('Recargas de crédito', 'Recargas de credito');

UPDATE `menus_admin`
   SET `nombre` = 'Devoluciones monedero'
 WHERE `current_page` = 'credito_devoluciones'
   AND `nombre` IN ('Devoluciones crédito', 'Devoluciones credito');
