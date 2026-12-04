-- Elimina columna booleana vendedor de usuario (no utilizada).
-- Rollback: ALTER TABLE usuario ADD COLUMN vendedor tinyint(1) NOT NULL DEFAULT 0;

ALTER TABLE `usuario` DROP COLUMN `vendedor`;
