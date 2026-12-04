-- Menús configurables del panel /cuenta por rol de usuario
CREATE TABLE IF NOT EXISTS `menus_cuenta` (
  `id_menu` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` VARCHAR(64) NOT NULL,
  `nombre` VARCHAR(120) NOT NULL,
  `icono` VARCHAR(64) NOT NULL DEFAULT 'fa-circle',
  `grupo` VARCHAR(32) NOT NULL DEFAULT 'principal',
  `orden` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `estado` ENUM('activo','inactivo') NOT NULL DEFAULT 'activo',
  `es_sistema` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id_menu`),
  UNIQUE KEY `uk_menus_cuenta_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `menus_cuenta_rol` (
  `id_menu` INT UNSIGNED NOT NULL,
  `rol` VARCHAR(32) NOT NULL,
  `activo` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id_menu`, `rol`),
  CONSTRAINT `fk_menus_cuenta_rol_menu` FOREIGN KEY (`id_menu`) REFERENCES `menus_cuenta` (`id_menu`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
