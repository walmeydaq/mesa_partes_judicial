-- Solicitudes de cupón (cuenta → admin)
-- Fecha: 2026-09-13

CREATE TABLE IF NOT EXISTS `directorio_cupon_solicitud` (
  `id_solicitud` INT(11) NOT NULL AUTO_INCREMENT,
  `id_usuario` INT(11) NOT NULL,
  `modulo` ENUM('directorio','comunidad') NOT NULL DEFAULT 'directorio',
  `estado` ENUM('pendiente','aprobada','rechazada') NOT NULL DEFAULT 'pendiente',
  `mensaje` VARCHAR(500) DEFAULT NULL,
  `nota_admin` VARCHAR(500) DEFAULT NULL,
  `id_cupon` INT(11) DEFAULT NULL,
  `id_admin` INT(11) DEFAULT NULL,
  `fecha_solicitud` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `fecha_resolucion` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id_solicitud`),
  KEY `idx_cupon_sol_usuario_mod_est` (`id_usuario`, `modulo`, `estado`),
  KEY `idx_cupon_sol_estado` (`estado`),
  KEY `idx_cupon_sol_fecha` (`fecha_solicitud`),
  KEY `idx_cupon_sol_cupon` (`id_cupon`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
