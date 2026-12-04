-- Baneo de IP: bans activos + eventos de seguimiento
CREATE TABLE IF NOT EXISTS `ip_ban` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ip` VARCHAR(45) NOT NULL,
  `motivo` VARCHAR(500) NOT NULL DEFAULT '',
  `origen` ENUM('manual','auto_login','auto_rate','auto_abuso') NOT NULL DEFAULT 'manual',
  `activo` TINYINT(1) NOT NULL DEFAULT 1,
  `expira_at` DATETIME NULL DEFAULT NULL,
  `creado_por` INT UNSIGNED NULL DEFAULT NULL,
  `creado_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `actualizado_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ip_ban_ip_activo` (`ip`, `activo`),
  KEY `idx_ip_ban_expira` (`expira_at`),
  KEY `idx_ip_ban_activo` (`activo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ip_ban_evento` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ip` VARCHAR(45) NOT NULL,
  `tipo` VARCHAR(40) NOT NULL,
  `detalle` VARCHAR(500) NULL DEFAULT NULL,
  `ruta` VARCHAR(255) NULL DEFAULT NULL,
  `creado_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ip_ban_evento_ip_fecha` (`ip`, `creado_at`),
  KEY `idx_ip_ban_evento_tipo` (`tipo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
