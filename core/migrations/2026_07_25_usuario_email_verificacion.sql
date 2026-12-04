-- Verificación de correo en usuario
ALTER TABLE `usuario`
  ADD COLUMN `email_verificado` TINYINT(1) NOT NULL DEFAULT 1
    COMMENT '1 = correo verificado' AFTER `email`,
  ADD COLUMN `email_verif_token_hash` VARCHAR(64) NULL DEFAULT NULL
    COMMENT 'SHA-256 del token de verificación' AFTER `email_verificado`,
  ADD COLUMN `email_verif_token_expira` DATETIME NULL DEFAULT NULL
    COMMENT 'Caducidad del token' AFTER `email_verif_token_hash`,
  ADD COLUMN `email_verif_enviado_at` DATETIME NULL DEFAULT NULL
    COMMENT 'Último envío de correo de verificación' AFTER `email_verif_token_expira`;
