-- Menú de cuenta "Mis Facturaciones": el usuario ve las facturas/boletas/notas de venta
-- emitidas a su nombre (tabla `ventas`). Aplicador idempotente: apply_menu_mis_facturaciones.php

INSERT INTO menus_cuenta (slug, nombre, icono, grupo, orden, estado, es_sistema)
VALUES ('mis_facturaciones', 'Mis Facturaciones', 'fa-file-invoice-dollar', 'principal', 3, 'activo', 1)
ON DUPLICATE KEY UPDATE nombre = VALUES(nombre), icono = VALUES(icono);
