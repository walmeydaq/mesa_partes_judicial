-- Membresías Comunidad: estado 'terminado' + historial de periodos contratados.
-- Aplicador: core/migrations/apply_comunidad_membresia_terminados.php

ALTER TABLE `comunidad_membresia`
  MODIFY COLUMN `estado` ENUM('pendiente','activo','vencido','terminado','cancelado') NOT NULL DEFAULT 'pendiente';

CREATE TABLE IF NOT EXISTS `comunidad_membresia_historial` (
  `id_historial` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_usuario` BIGINT(20) UNSIGNED NOT NULL,
  `periodo` ENUM('mensual','anual') DEFAULT NULL,
  `fecha_inicio` DATE DEFAULT NULL,
  `fecha_fin` DATE DEFAULT NULL,
  `fecha_cierre` DATE NOT NULL,
  `estado` ENUM('vencido','terminado') NOT NULL,
  `motivo` VARCHAR(255) DEFAULT NULL,
  `id_admin` BIGINT(20) UNSIGNED DEFAULT NULL,
  `id_pago` BIGINT(20) UNSIGNED DEFAULT NULL,
  `fecha_registro` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_historial`),
  KEY `idx_comu_hist_usuario` (`id_usuario`),
  KEY `idx_comu_hist_estado` (`estado`, `fecha_cierre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
