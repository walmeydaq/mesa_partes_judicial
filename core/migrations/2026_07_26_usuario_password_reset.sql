-- Recuperación de contraseña por correo (token de un solo uso)
ALTER TABLE `usuario`
  ADD COLUMN `password_reset_token_hash` VARCHAR(64) NULL DEFAULT NULL
    COMMENT 'SHA-256 del token de recuperación de clave' AFTER `email_verif_enviado_at`,
  ADD COLUMN `password_reset_token_expira` DATETIME NULL DEFAULT NULL
    COMMENT 'Caducidad del token de recuperación (1 hora)' AFTER `password_reset_token_hash`,
  ADD COLUMN `password_reset_enviado_at` DATETIME NULL DEFAULT NULL
    COMMENT 'Último envío de correo de recuperación' AFTER `password_reset_token_expira`;
