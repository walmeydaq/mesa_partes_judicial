-- Marketplace: valoraciones y reportes al vendedor.
-- Aplicador: core/migrations/apply_marketplace_valoraciones_reportes.php

CREATE TABLE IF NOT EXISTS `marketplace_vendedor_valoracion` (
  `id_valoracion` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_vendedor` BIGINT(20) UNSIGNED NOT NULL COMMENT 'usuario dueño del anuncio',
  `id_usuario` BIGINT(20) UNSIGNED NOT NULL COMMENT 'quien valora',
  `id_producto` BIGINT UNSIGNED DEFAULT NULL COMMENT 'anuncio desde el que valoró',
  `puntuacion` TINYINT UNSIGNED NOT NULL,
  `comentario` TEXT DEFAULT NULL,
  `estado` ENUM('activo','oculto') NOT NULL DEFAULT 'activo',
  `fecha_valoracion` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_valoracion`),
  UNIQUE KEY `uk_mp_val_vendedor_usuario` (`id_vendedor`, `id_usuario`),
  KEY `idx_mp_val_vendedor_estado` (`id_vendedor`, `estado`),
  KEY `idx_mp_val_estado_fecha` (`estado`, `fecha_valoracion`),
  KEY `idx_mp_val_producto` (`id_producto`),
  CONSTRAINT `chk_mp_val_puntuacion` CHECK (`puntuacion` BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `marketplace_vendedor_reporte` (
  `id_reporte` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_vendedor` BIGINT(20) UNSIGNED NOT NULL,
  `id_usuario` BIGINT(20) UNSIGNED NOT NULL,
  `id_producto` BIGINT UNSIGNED DEFAULT NULL,
  `motivo` ENUM('spam','engaño','contenido_inapropiado','estafa','otro') NOT NULL DEFAULT 'otro',
  `comentario` VARCHAR(500) DEFAULT NULL,
  `estado` ENUM('pendiente','revisado') NOT NULL DEFAULT 'pendiente',
  `fecha_reporte` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `fecha_revision` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id_reporte`),
  UNIQUE KEY `uk_mp_rep_vendedor_usuario` (`id_vendedor`, `id_usuario`),
  KEY `idx_mp_rep_estado` (`estado`, `fecha_reporte`),
  KEY `idx_mp_rep_vendedor` (`id_vendedor`),
  KEY `idx_mp_rep_producto` (`id_producto`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
