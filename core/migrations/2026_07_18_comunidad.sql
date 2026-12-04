-- Módulo Comunidad: membresía anual para usuarios (rol = 'usuario').
-- Se activa al subir el comprobante Yape/Plin y el admin verifica luego.
-- Aplicador idempotente: core/migrations/apply_comunidad.php

-- Membresía (un registro por usuario, estado vigente).
CREATE TABLE IF NOT EXISTS `comunidad_membresia` (
  `id_membresia` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_usuario` BIGINT(20) UNSIGNED NOT NULL,
  `estado` ENUM('activo','vencido','cancelado') NOT NULL DEFAULT 'activo',
  `fecha_inicio` DATE DEFAULT NULL,
  `fecha_fin` DATE DEFAULT NULL,
  `fecha_registro` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `fecha_actualizacion` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_membresia`),
  UNIQUE KEY `uk_comunidad_membresia_usuario` (`id_usuario`),
  KEY `idx_comunidad_membresia_estado` (`estado`, `fecha_fin`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Pagos / comprobantes (historial de suscripciones y renovaciones).
CREATE TABLE IF NOT EXISTS `comunidad_pago` (
  `id_pago` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_usuario` BIGINT(20) UNSIGNED NOT NULL,
  `monto` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `pago_metodo` ENUM('yape','plin') NOT NULL,
  `pago_estado` ENUM('en_revision','pagado','rechazado') NOT NULL DEFAULT 'en_revision',
  `pago_referencia` VARCHAR(120) DEFAULT NULL,
  `voucher_url` VARCHAR(255) DEFAULT NULL,
  `motivo_rechazo` VARCHAR(255) DEFAULT NULL,
  `id_admin_aprobador` BIGINT(20) UNSIGNED DEFAULT NULL,
  `fecha_solicitud` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `fecha_aprobacion` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id_pago`),
  KEY `idx_comunidad_pago_usuario` (`id_usuario`),
  KEY `idx_comunidad_pago_estado` (`pago_estado`, `fecha_solicitud`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Configuración (precio anual + beneficios) en la tabla única `configuracion`.
-- Los números/QR Yape y Plin se reutilizan de las columnas existentes de `configuracion`.
ALTER TABLE `configuracion`
  ADD COLUMN `comunidad_precio_anual` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  ADD COLUMN `comunidad_beneficios` TEXT DEFAULT NULL;

-- Menú admin (registro idempotente en el aplicador).
INSERT INTO `menus_admin` (`nombre`, `url`, `current_page`, `icono`, `orden`, `estado`)
SELECT 'Comunidad', '../comunidad/comunidad.php', 'comunidad', 'fas fa-users', 41, 'activo'
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `menus_admin` WHERE `current_page` = 'comunidad' LIMIT 1);
