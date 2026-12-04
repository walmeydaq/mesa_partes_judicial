-- ============================================================
--  MIGRACIÓN: registro de descansos de repartidores
--  Fecha    : 2026-06-08
--  Objetivo : Historial de descansos y control de estado_logistico
--             desde el módulo pedidos_repartidor.
-- ============================================================

START TRANSACTION;

CREATE TABLE IF NOT EXISTS `repartidor_descansos` (
  `id_descanso` int(11) NOT NULL AUTO_INCREMENT,
  `id_repartidor` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `fecha_inicio` datetime NOT NULL,
  `fecha_fin` datetime DEFAULT NULL,
  `duracion_minutos` int(11) DEFAULT NULL,
  `estado` enum('activo','finalizado') NOT NULL DEFAULT 'activo',
  PRIMARY KEY (`id_descanso`),
  KEY `idx_rep_descanso_rep` (`id_repartidor`),
  KEY `idx_rep_descanso_usuario` (`id_usuario`),
  KEY `idx_rep_descanso_inicio` (`fecha_inicio`),
  KEY `idx_rep_descanso_estado` (`estado`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

COMMIT;

-- ============================================================
-- ROLLBACK manual (referencia)
-- DROP TABLE IF EXISTS `repartidor_descansos`;
-- ============================================================
