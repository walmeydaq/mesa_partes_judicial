-- Renombra el código de rol 'cliente' a 'usuario' en datos existentes y ajusta el DEFAULT.
-- Idempotente: solo afecta filas con rol 'cliente'. La lógica del catálogo y del
-- DEFAULT se maneja en apply_rol_cliente_a_usuario.php (requiere comprobaciones).

-- Usuarios existentes.
UPDATE `usuario` SET `rol` = 'usuario' WHERE `rol` = 'cliente';

-- Menús de cuenta por rol: crear filas 'usuario' a partir de las 'cliente' y eliminar las viejas.
INSERT INTO `menus_cuenta_rol` (`id_menu`, `rol`, `activo`)
SELECT `id_menu`, 'usuario', `activo` FROM `menus_cuenta_rol` WHERE `rol` = 'cliente'
ON DUPLICATE KEY UPDATE `activo` = VALUES(`activo`);

DELETE FROM `menus_cuenta_rol` WHERE `rol` = 'cliente';
