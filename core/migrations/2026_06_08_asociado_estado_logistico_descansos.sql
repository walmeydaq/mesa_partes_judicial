-- ============================================================
--  MIGRACIÓN: estado_logistico y descansos para asociados
--  Fecha    : 2026-06-08
-- ============================================================

START TRANSACTION;

ALTER TABLE `asociados`
  ADD COLUMN IF NOT EXISTS `estado_logistico`
    enum('stand-by','en-ruta','descanso','offline') NOT NULL DEFAULT 'offline'
    AFTER `estado`;

CREATE TABLE IF NOT EXISTS `asociado_descansos` (
  `id_descanso` int(11) NOT NULL AUTO_INCREMENT,
  `id_asociado` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `fecha_inicio` datetime NOT NULL,
  `fecha_fin` datetime DEFAULT NULL,
  `duracion_minutos` int(11) DEFAULT NULL,
  `estado` enum('activo','finalizado') NOT NULL DEFAULT 'activo',
  PRIMARY KEY (`id_descanso`),
  KEY `idx_asoc_descanso_asoc` (`id_asociado`),
  KEY `idx_asoc_descanso_usuario` (`id_usuario`),
  KEY `idx_asoc_descanso_inicio` (`fecha_inicio`),
  KEY `idx_asoc_descanso_estado` (`estado`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

COMMIT;

-- ROLLBACK: ALTER TABLE asociados DROP COLUMN estado_logistico;
-- DROP TABLE IF EXISTS asociado_descansos;
