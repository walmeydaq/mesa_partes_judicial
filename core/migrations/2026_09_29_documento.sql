-- Documentos, bandeja y consulta de legajos.

CREATE TABLE IF NOT EXISTS `tipo_doc` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `codigo` varchar(12) NOT NULL,
  `descripcion` varchar(80) NOT NULL,
  `estado` varchar(10) NOT NULL DEFAULT 'activo',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_tipo_doc_codigo` (`codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `tipo_doc` (`codigo`, `descripcion`, `estado`)
SELECT 'DEMANDA', 'Demanda', 'activo' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `tipo_doc` WHERE `codigo` = 'DEMANDA');
INSERT INTO `tipo_doc` (`codigo`, `descripcion`, `estado`)
SELECT 'DJ', 'DJ', 'activo' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `tipo_doc` WHERE `codigo` = 'DJ');
INSERT INTO `tipo_doc` (`codigo`, `descripcion`, `estado`)
SELECT 'AD', 'Archivo de legajo', 'activo' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `tipo_doc` WHERE `codigo` = 'AD');
INSERT INTO `tipo_doc` (`codigo`, `descripcion`, `estado`)
SELECT 'AE', 'Archivo de expediente', 'activo' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `tipo_doc` WHERE `codigo` = 'AE');
INSERT INTO `tipo_doc` (`codigo`, `descripcion`, `estado`)
SELECT 'RE', 'Ejecución', 'activo' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `tipo_doc` WHERE `codigo` = 'RE');
INSERT INTO `tipo_doc` (`codigo`, `descripcion`, `estado`)
SELECT 'ESCRITO', 'Escrito', 'activo' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `tipo_doc` WHERE `codigo` = 'ESCRITO');
INSERT INTO `tipo_doc` (`codigo`, `descripcion`, `estado`)
SELECT 'RESOLUCION', 'Resolución', 'activo' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `tipo_doc` WHERE `codigo` = 'RESOLUCION');

CREATE TABLE IF NOT EXISTS `calificacion` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `codigo` varchar(12) NOT NULL,
  `descripcion` varchar(80) NOT NULL,
  `estado` varchar(10) NOT NULL DEFAULT 'activo',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_calificacion_codigo` (`codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `calificacion` (`codigo`, `descripcion`, `estado`)
SELECT 'PROC', 'Procedente', 'activo' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `calificacion` WHERE `codigo` = 'PROC');
INSERT INTO `calificacion` (`codigo`, `descripcion`, `estado`)
SELECT 'IMPR', 'Improcedente', 'activo' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `calificacion` WHERE `codigo` = 'IMPR');
INSERT INTO `calificacion` (`codigo`, `descripcion`, `estado`)
SELECT 'OBS', 'Observado', 'activo' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `calificacion` WHERE `codigo` = 'OBS');
INSERT INTO `calificacion` (`codigo`, `descripcion`, `estado`)
SELECT 'ARCH', 'Archivo', 'activo' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `calificacion` WHERE `codigo` = 'ARCH');

CREATE TABLE IF NOT EXISTS `estado_mov_doc` (
  `id` char(2) NOT NULL,
  `descripcion` varchar(80) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `estado_mov_doc` (`id`, `descripcion`) VALUES
('01', 'En bandeja'),
('03', 'Concluido'),
('04', 'Enviado'),
('05', 'Registrado')
ON DUPLICATE KEY UPDATE `descripcion` = VALUES(`descripcion`);

CREATE TABLE IF NOT EXISTS `documento_serie` (
  `anio` smallint(5) UNSIGNED NOT NULL,
  `clase` char(2) NOT NULL,
  `correlativo` int(10) UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`anio`, `clase`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `documento` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `numero` varchar(20) NOT NULL,
  `clase` char(2) NOT NULL,
  `anio_serie` smallint(5) UNSIGNED NOT NULL,
  `estado_id` char(2) NOT NULL DEFAULT '02',
  `id_legajo` bigint(20) UNSIGNED DEFAULT NULL,
  `id_expediente` bigint(20) UNSIGNED DEFAULT NULL,
  `id_tipo_doc` int(10) UNSIGNED NOT NULL,
  `nro` varchar(20) NOT NULL DEFAULT '',
  `anio` char(4) NOT NULL DEFAULT '',
  `siglas` varchar(20) NOT NULL DEFAULT '',
  `sumilla` varchar(255) NOT NULL DEFAULT '',
  `procedencia` varchar(120) NOT NULL DEFAULT '',
  `destinatario` varchar(120) NOT NULL DEFAULT '',
  `fecha_recepcion` date DEFAULT NULL,
  `observacion` varchar(255) NOT NULL DEFAULT '',
  `monto` decimal(12,2) NOT NULL DEFAULT 0.00,
  `id_area_destino` int(10) UNSIGNED DEFAULT NULL,
  `id_personal_destino` int(10) UNSIGNED DEFAULT NULL,
  `id_cargo_destino` int(10) UNSIGNED DEFAULT NULL,
  `id_usuario` bigint(20) UNSIGNED NOT NULL,
  `fecha_ing` datetime NOT NULL,
  `id_calificacion` int(10) UNSIGNED DEFAULT NULL,
  `id_calificacion2` int(10) UNSIGNED DEFAULT NULL,
  `id_calificacion3` int(10) UNSIGNED DEFAULT NULL,
  `calificacion_sumilla` varchar(255) NOT NULL DEFAULT '',
  `calificacion_fecha` date DEFAULT NULL,
  `dias_plazo` smallint(5) UNSIGNED NOT NULL DEFAULT 0,
  `fecha_plazo` date DEFAULT NULL,
  `id_usuario_califica` bigint(20) UNSIGNED DEFAULT NULL,
  `pronuncia_user` bigint(20) UNSIGNED DEFAULT NULL,
  `pronuncia_doc_id` int(10) UNSIGNED DEFAULT NULL,
  `pronuncia_fecha` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_documento_numero` (`numero`),
  KEY `idx_documento_usuario` (`id_usuario`, `fecha_ing`),
  KEY `idx_documento_legajo` (`id_legajo`),
  KEY `idx_documento_expediente` (`id_expediente`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `documento_archivo` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_documento` int(10) UNSIGNED NOT NULL,
  `nombre` varchar(180) NOT NULL,
  `ruta` varchar(255) NOT NULL,
  `orden` smallint(5) UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `idx_documento_archivo_doc` (`id_documento`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `mov_doc` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_documento` int(10) UNSIGNED NOT NULL,
  `id_usuario_origen` bigint(20) UNSIGNED NOT NULL,
  `id_usuario_destino` bigint(20) UNSIGNED NOT NULL,
  `id_area` int(10) UNSIGNED DEFAULT NULL,
  `id_personal` int(10) UNSIGNED DEFAULT NULL,
  `id_cargo` int(10) UNSIGNED DEFAULT NULL,
  `estado_id` char(2) NOT NULL,
  `fecha_ing` datetime NOT NULL,
  `fecha_recepcion` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_mov_doc_destino` (`id_usuario_destino`, `estado_id`),
  KEY `idx_mov_doc_origen` (`id_usuario_origen`),
  KEY `idx_mov_doc_documento` (`id_documento`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
