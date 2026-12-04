-- SMTP / correo saliente en configuracion (Gmail y corporativo)
ALTER TABLE `configuracion`
  ADD COLUMN `smtp_activo` TINYINT(1) NOT NULL DEFAULT 0
    COMMENT '1 = envíos SMTP habilitados' AFTER `google_maps_api_key`,
  ADD COLUMN `smtp_host` VARCHAR(255) NULL DEFAULT NULL
    COMMENT 'Servidor SMTP' AFTER `smtp_activo`,
  ADD COLUMN `smtp_puerto` SMALLINT UNSIGNED NOT NULL DEFAULT 587
    COMMENT 'Puerto SMTP (587 TLS / 465 SSL)' AFTER `smtp_host`,
  ADD COLUMN `smtp_encriptacion` VARCHAR(16) NOT NULL DEFAULT 'tls'
    COMMENT 'tls | ssl | none' AFTER `smtp_puerto`,
  ADD COLUMN `smtp_usuario` VARCHAR(255) NULL DEFAULT NULL
    COMMENT 'Usuario SMTP' AFTER `smtp_encriptacion`,
  ADD COLUMN `smtp_clave` VARCHAR(255) NULL DEFAULT NULL
    COMMENT 'Clave SMTP o app password' AFTER `smtp_usuario`,
  ADD COLUMN `smtp_from_email` VARCHAR(255) NULL DEFAULT NULL
    COMMENT 'Remitente From' AFTER `smtp_clave`,
  ADD COLUMN `smtp_from_nombre` VARCHAR(150) NULL DEFAULT NULL
    COMMENT 'Nombre visible From' AFTER `smtp_from_email`,
  ADD COLUMN `smtp_reply_to` VARCHAR(255) NULL DEFAULT NULL
    COMMENT 'Reply-To opcional' AFTER `smtp_from_nombre`;
