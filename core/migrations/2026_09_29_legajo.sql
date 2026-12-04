-- Registro de legajos (cuenta y admin). Idempotente.

CREATE TABLE IF NOT EXISTS `estado_tramite` (
  `id` char(2) NOT NULL,
  `descripcion` varchar(80) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `estado_tramite` (`id`, `descripcion`) VALUES
('01', 'Edición'),
('02', 'En trámite'),
('03', 'Anulado'),
('04', 'Archivo'),
('05', 'En ejecución'),
('06', 'Acumulado')
ON DUPLICATE KEY UPDATE `descripcion` = VALUES(`descripcion`);

CREATE TABLE IF NOT EXISTS `tipo_documento` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `codigo` char(2) NOT NULL,
  `descripcion` varchar(80) NOT NULL,
  `estado` varchar(10) NOT NULL DEFAULT 'activo',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_tipo_documento_codigo` (`codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `tipo_documento` (`codigo`, `descripcion`, `estado`)
SELECT 'LG', 'Legajo juzgado', 'activo' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `tipo_documento` WHERE `codigo` = 'LG');
INSERT INTO `tipo_documento` (`codigo`, `descripcion`, `estado`)
SELECT 'LF', 'Legajo fiscalía', 'activo' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `tipo_documento` WHERE `codigo` = 'LF');
INSERT INTO `tipo_documento` (`codigo`, `descripcion`, `estado`)
SELECT 'EX', 'Expediente', 'activo' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `tipo_documento` WHERE `codigo` = 'EX');

CREATE TABLE IF NOT EXISTS `distrito_judicial` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `codigo` varchar(12) NOT NULL,
  `descripcion` varchar(120) NOT NULL,
  `estado` varchar(10) NOT NULL DEFAULT 'activo',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_distrito_judicial_codigo` (`codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `organo_judicial` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `codigo` varchar(12) NOT NULL,
  `descripcion` varchar(120) NOT NULL,
  `estado` varchar(10) NOT NULL DEFAULT 'activo',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_organo_judicial_codigo` (`codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `especialidad` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `codigo` varchar(12) NOT NULL,
  `descripcion` varchar(120) NOT NULL,
  `estado` varchar(10) NOT NULL DEFAULT 'activo',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_especialidad_codigo` (`codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `materia` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `codigo` varchar(12) NOT NULL,
  `descripcion` varchar(120) NOT NULL,
  `estado` varchar(10) NOT NULL DEFAULT 'activo',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_materia_codigo` (`codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `via_procedimental` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `codigo` varchar(12) NOT NULL,
  `descripcion` varchar(120) NOT NULL,
  `estado` varchar(10) NOT NULL DEFAULT 'activo',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_via_procedimental_codigo` (`codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `etapa_procesal` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `codigo` varchar(12) NOT NULL,
  `descripcion` varchar(200) NOT NULL,
  `estado` varchar(10) NOT NULL DEFAULT 'activo',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_etapa_procesal_codigo` (`codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tipo_pretension` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `codigo` varchar(12) NOT NULL,
  `descripcion` varchar(120) NOT NULL,
  `estado` varchar(10) NOT NULL DEFAULT 'activo',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_tipo_pretension_codigo` (`codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tipo_demandante` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `codigo` varchar(12) NOT NULL,
  `descripcion` varchar(120) NOT NULL,
  `estado` varchar(10) NOT NULL DEFAULT 'activo',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_tipo_demandante_codigo` (`codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tipo_obligacion` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `codigo` varchar(12) NOT NULL,
  `descripcion` varchar(120) NOT NULL,
  `estado` varchar(10) NOT NULL DEFAULT 'activo',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_tipo_obligacion_codigo` (`codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `especialista` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `codigo` varchar(12) NOT NULL,
  `descripcion` varchar(120) NOT NULL,
  `estado` varchar(10) NOT NULL DEFAULT 'activo',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_especialista_codigo` (`codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `categoria_procesal` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `codigo` varchar(12) NOT NULL,
  `descripcion` varchar(120) NOT NULL,
  `estado` varchar(10) NOT NULL DEFAULT 'activo',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_categoria_procesal_codigo` (`codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `clasificacion_procesal` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `codigo` varchar(12) NOT NULL,
  `descripcion` varchar(120) NOT NULL,
  `estado` varchar(10) NOT NULL DEFAULT 'activo',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_clasificacion_procesal_codigo` (`codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `despacho` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `codigo` varchar(12) NOT NULL,
  `descripcion` varchar(120) NOT NULL,
  `estado` varchar(10) NOT NULL DEFAULT 'activo',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_despacho_codigo` (`codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `linea` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `codigo` varchar(12) NOT NULL,
  `descripcion` varchar(80) NOT NULL,
  `estado` varchar(10) NOT NULL DEFAULT 'activo',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_linea_codigo` (`codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `linea` (`codigo`, `descripcion`, `estado`)
SELECT '01', 'Procuraduría', 'activo' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `linea` WHERE `codigo` = '01');

CREATE TABLE IF NOT EXISTS `area_trabajo` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `codigo` varchar(12) NOT NULL,
  `descripcion` varchar(120) NOT NULL,
  `estado` varchar(10) NOT NULL DEFAULT 'activo',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_area_trabajo_codigo` (`codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cargo` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `codigo` varchar(12) NOT NULL,
  `descripcion` varchar(120) NOT NULL,
  `estado` varchar(10) NOT NULL DEFAULT 'activo',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_cargo_codigo` (`codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `personal` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `codigo` varchar(12) NOT NULL,
  `nombres` varchar(80) NOT NULL,
  `apellido_paterno` varchar(80) NOT NULL DEFAULT '',
  `apellido_materno` varchar(80) NOT NULL DEFAULT '',
  `id_area_trabajo` int(10) UNSIGNED DEFAULT NULL,
  `id_cargo` int(10) UNSIGNED DEFAULT NULL,
  `estado` varchar(10) NOT NULL DEFAULT 'activo',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_personal_codigo` (`codigo`),
  KEY `idx_personal_area` (`id_area_trabajo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tipo_parte` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `codigo` varchar(12) NOT NULL,
  `descripcion` varchar(80) NOT NULL,
  `estado` varchar(10) NOT NULL DEFAULT 'activo',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_tipo_parte_codigo` (`codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `tipo_parte` (`codigo`, `descripcion`, `estado`)
SELECT 'PJ', 'Poder Judicial', 'activo' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `tipo_parte` WHERE `codigo` = 'PJ');

CREATE TABLE IF NOT EXISTS `parte` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `codigo` char(8) NOT NULL,
  `tipo_persona` varchar(12) NOT NULL DEFAULT 'juridica',
  `numero_doc` varchar(11) NOT NULL DEFAULT '',
  `ape_paterno` varchar(150) NOT NULL DEFAULT '',
  `ape_materno` varchar(150) NOT NULL DEFAULT '',
  `nombres` varchar(150) NOT NULL DEFAULT '',
  `razon_social` varchar(150) NOT NULL DEFAULT '',
  `direccion` varchar(120) NOT NULL DEFAULT '',
  `telefono` varchar(120) NOT NULL DEFAULT '',
  `correo` varchar(120) NOT NULL DEFAULT '',
  `estado` varchar(10) NOT NULL DEFAULT 'activo',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_parte_codigo` (`codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `parte` (`codigo`, `tipo_persona`, `razon_social`, `estado`)
SELECT '01000000', 'juridica', 'Poder Judicial', 'activo' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `parte` WHERE `codigo` = '01000000');
INSERT INTO `parte` (`codigo`, `tipo_persona`, `razon_social`, `estado`)
SELECT '02000001', 'juridica', 'Poder Judicial', 'activo' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `parte` WHERE `codigo` = '02000001');

CREATE TABLE IF NOT EXISTS `legajo_serie` (
  `anio` char(2) NOT NULL,
  `id_usuario` bigint(20) UNSIGNED NOT NULL,
  `correlativo` int(10) UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`anio`, `id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `legajo` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `tipo` char(2) NOT NULL,
  `anio` smallint(5) UNSIGNED NOT NULL,
  `estado_id` char(2) NOT NULL,
  `fecha_doc` datetime NOT NULL,
  `fecha_ing` datetime NOT NULL,
  `id_distrito_judicial` int(10) UNSIGNED NOT NULL,
  `id_organo_judicial` int(10) UNSIGNED NOT NULL,
  `id_especialidad` int(10) UNSIGNED NOT NULL,
  `id_materia` int(10) UNSIGNED NOT NULL,
  `id_tipo_documento` int(10) UNSIGNED NOT NULL,
  `id_via_procedimental` int(10) UNSIGNED DEFAULT NULL,
  `id_etapa_procesal` int(10) UNSIGNED DEFAULT NULL,
  `id_tipo_pretension` int(10) UNSIGNED DEFAULT NULL,
  `id_tipo_demandante` int(10) UNSIGNED DEFAULT NULL,
  `id_tipo_obligacion` int(10) UNSIGNED DEFAULT NULL,
  `id_especialista` int(10) UNSIGNED DEFAULT NULL,
  `id_categoria_procesal` int(10) UNSIGNED DEFAULT NULL,
  `id_clasificacion_procesal` int(10) UNSIGNED DEFAULT NULL,
  `id_despacho` int(10) UNSIGNED DEFAULT NULL,
  `id_linea` int(10) UNSIGNED DEFAULT NULL,
  `nro_externo` varchar(20) NOT NULL DEFAULT '',
  `cuaderno` varchar(10) NOT NULL DEFAULT '',
  `dj` varchar(10) NOT NULL DEFAULT '',
  `dependencia` varchar(10) NOT NULL DEFAULT '',
  `especialidad_cod` varchar(10) NOT NULL DEFAULT '',
  `nro_juzgado` varchar(10) NOT NULL DEFAULT '',
  `nro_caso` varchar(20) NOT NULL DEFAULT '',
  `monto_pretension` decimal(12,2) NOT NULL DEFAULT 0.00,
  `monto_otorgado` decimal(12,2) NOT NULL DEFAULT 0.00,
  `monto_intereses` decimal(12,2) NOT NULL DEFAULT 0.00,
  `saldo_pretension` decimal(12,2) NOT NULL DEFAULT 0.00,
  `id_area_destino` int(10) UNSIGNED NOT NULL,
  `id_personal_destino` int(10) UNSIGNED NOT NULL,
  `id_cargo_destino` int(10) UNSIGNED NOT NULL,
  `observacion` varchar(255) NOT NULL DEFAULT '',
  `obs_lg` varchar(250) NOT NULL DEFAULT '',
  `id_usuario` bigint(20) UNSIGNED NOT NULL,
  `acumulado` varchar(16) NOT NULL DEFAULT '',
  `predeterminado` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_legajo_usuario` (`id_usuario`, `fecha_ing`),
  KEY `idx_legajo_estado` (`estado_id`),
  KEY `idx_legajo_anio` (`anio`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `legajo_expediente` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `id_legajo` bigint(20) UNSIGNED NOT NULL,
  `predeterminado` tinyint(1) NOT NULL DEFAULT 1,
  `estado_id` char(2) NOT NULL,
  `fecha_doc` datetime NOT NULL,
  `fecha_ing` datetime NOT NULL,
  `id_distrito_judicial` int(10) UNSIGNED NOT NULL,
  `id_organo_judicial` int(10) UNSIGNED NOT NULL,
  `id_especialidad` int(10) UNSIGNED NOT NULL,
  `id_materia` int(10) UNSIGNED NOT NULL,
  `id_tipo_documento` int(10) UNSIGNED NOT NULL,
  `nro_externo` varchar(20) NOT NULL DEFAULT '',
  `cuaderno` varchar(10) NOT NULL DEFAULT '',
  `dj` varchar(10) NOT NULL DEFAULT '',
  `dependencia` varchar(10) NOT NULL DEFAULT '',
  `especialidad_cod` varchar(10) NOT NULL DEFAULT '',
  `nro_juzgado` varchar(10) NOT NULL DEFAULT '',
  `nro_caso` varchar(20) NOT NULL DEFAULT '',
  `id_area_destino` int(10) UNSIGNED NOT NULL,
  `id_personal_destino` int(10) UNSIGNED NOT NULL,
  `id_cargo_destino` int(10) UNSIGNED NOT NULL,
  `observacion` varchar(250) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  KEY `idx_legajo_expediente_legajo` (`id_legajo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `legajo_parte` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_legajo` bigint(20) UNSIGNED NOT NULL,
  `item` char(4) NOT NULL,
  `id_parte` int(10) UNSIGNED NOT NULL,
  `id_tipo_parte` int(10) UNSIGNED NOT NULL,
  `fecha_ing` datetime NOT NULL,
  `id_usuario` bigint(20) UNSIGNED NOT NULL,
  `estado_id` char(2) NOT NULL DEFAULT '02',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_legajo_parte_item` (`id_legajo`, `id_tipo_parte`, `item`),
  KEY `idx_legajo_parte_legajo` (`id_legajo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `legajo_historial` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `c_clave` bigint(20) UNSIGNED NOT NULL,
  `n_tabla` smallint(5) UNSIGNED NOT NULL,
  `hd_id` char(2) NOT NULL,
  `id_usuario` bigint(20) UNSIGNED NOT NULL,
  `fecha` datetime NOT NULL,
  `motivo` varchar(100) NOT NULL DEFAULT '',
  `gls` varchar(20) NOT NULL DEFAULT '',
  `id_area_trabajo` int(10) UNSIGNED DEFAULT NULL,
  `id_cargo` int(10) UNSIGNED DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_legajo_historial_clave` (`n_tabla`, `c_clave`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
