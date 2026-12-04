-- Rol afiliado para propietarios del directorio
ALTER TABLE `usuario`
  MODIFY COLUMN `rol` enum('cliente','admin','asociado','repartidor','paciente','afiliado') NOT NULL DEFAULT 'cliente';

-- Tabla principal de afiliados del directorio
CREATE TABLE IF NOT EXISTS `directorio_afiliados` (
  `id_afiliado` int(11) NOT NULL AUTO_INCREMENT,
  `id_usuario` bigint(20) UNSIGNED DEFAULT NULL,
  `id_asociado` int(11) DEFAULT NULL,
  `nombre_comercial` varchar(150) NOT NULL,
  `razon_social` varchar(200) DEFAULT NULL,
  `ruc` varchar(15) DEFAULT NULL,
  `slug` varchar(150) NOT NULL,
  `id_rubro` int(11) DEFAULT NULL,
  `id_plan` int(11) NOT NULL DEFAULT 1,
  `id_departamento` int(11) DEFAULT NULL,
  `id_provincia` int(11) DEFAULT NULL,
  `id_distrito` int(11) DEFAULT NULL,
  `direccion` varchar(255) DEFAULT NULL,
  `latitud` decimal(10,8) DEFAULT NULL,
  `longitud` decimal(11,8) DEFAULT NULL,
  `detalle` text DEFAULT NULL,
  `logotipo` varchar(255) DEFAULT NULL,
  `imagen_portada` varchar(255) DEFAULT NULL,
  `whatsapp` varchar(20) DEFAULT NULL,
  `facebook` varchar(255) DEFAULT NULL,
  `instagram` varchar(255) DEFAULT NULL,
  `tiktok` varchar(255) DEFAULT NULL,
  `youtube` varchar(255) DEFAULT NULL,
  `correo` varchar(100) DEFAULT NULL,
  `enlace_externo` varchar(255) DEFAULT NULL,
  `destacado` tinyint(1) NOT NULL DEFAULT 0,
  `recomendado` tinyint(1) NOT NULL DEFAULT 0,
  `verificado` tinyint(1) NOT NULL DEFAULT 0,
  `visitas` int(11) NOT NULL DEFAULT 0,
  `estado` enum('pendiente','activo','inactivo','rechazado') NOT NULL DEFAULT 'pendiente',
  `meta_titulo` varchar(200) DEFAULT NULL,
  `meta_descripcion` varchar(300) DEFAULT NULL,
  `fecha_registro` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_afiliado`),
  UNIQUE KEY `uq_afiliado_slug` (`slug`),
  KEY `idx_afiliado_rubro` (`id_rubro`),
  KEY `idx_afiliado_plan` (`id_plan`),
  KEY `idx_afiliado_distrito` (`id_distrito`),
  KEY `idx_afiliado_estado` (`estado`),
  KEY `idx_afiliado_recomendado` (`recomendado`),
  KEY `idx_afiliado_usuario` (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `directorio_afiliado_horarios` (
  `id_horario` int(11) NOT NULL AUTO_INCREMENT,
  `id_afiliado` int(11) NOT NULL,
  `dia_semana` enum('Lunes','Martes','Miércoles','Jueves','Viernes','Sábado','Domingo') NOT NULL,
  `hora_inicio` time NOT NULL,
  `hora_fin` time NOT NULL,
  `estado` enum('activo','inactivo') NOT NULL DEFAULT 'activo',
  PRIMARY KEY (`id_horario`),
  KEY `idx_horario_afiliado` (`id_afiliado`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `directorio_afiliado_solicitud` (
  `id_solicitud` int(11) NOT NULL AUTO_INCREMENT,
  `id_afiliado` int(11) NOT NULL,
  `id_plan` int(11) NOT NULL,
  `datos_json` text DEFAULT NULL,
  `estado` enum('pendiente','aprobada','rechazada') NOT NULL DEFAULT 'pendiente',
  `fecha_solicitud` datetime NOT NULL DEFAULT current_timestamp(),
  `fecha_resolucion` datetime DEFAULT NULL,
  `resuelto_por` int(11) DEFAULT NULL,
  PRIMARY KEY (`id_solicitud`),
  KEY `idx_solicitud_afiliado` (`id_afiliado`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
