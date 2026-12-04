-- ============================================================
--  MIGRACIÓN: Horarios Repartidores
--  Fecha    : 2026-06-08
--  Objetivo : Tabla repartidores_horarios, menú admin y permisos
--             (misma lógica que asociados_horarios).
--  Idempotente donde aplica (CREATE IF NOT EXISTS, INSERT IGNORE).
-- ============================================================

START TRANSACTION;

CREATE TABLE IF NOT EXISTS `repartidores_horarios` (
  `id_horario` int(11) NOT NULL AUTO_INCREMENT,
  `id_repartidor` int(11) NOT NULL,
  `dia_semana` enum('Lunes','Martes','Miércoles','Jueves','Viernes','Sábado','Domingo') NOT NULL,
  `hora_inicio` time NOT NULL,
  `hora_fin` time NOT NULL,
  `estado` enum('activo','inactivo') DEFAULT 'activo',
  PRIMARY KEY (`id_horario`),
  KEY `fk_horario_repartidor` (`id_repartidor`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `menus_admin`
  (`nombre`, `url`, `current_page`, `icono`, `orden`, `es_inicio`, `estado`)
SELECT * FROM (SELECT
   'Horarios Repartidores' AS nombre,
   '../repartidores_horarios/repartidores_horarios.php' AS url,
   'repartidores_horarios' AS current_page,
   'fas fa-clock' AS icono,
   5 AS orden,
   0 AS es_inicio,
   'activo' AS estado
) AS t
WHERE NOT EXISTS (SELECT 1 FROM `menus_admin` WHERE current_page = 'repartidores_horarios');

INSERT IGNORE INTO `menus_admin_giros` (`id_menu`, `id_giro`)
SELECT m.id_menu, 3
  FROM `menus_admin` m
 WHERE m.current_page = 'repartidores_horarios';

INSERT IGNORE INTO `usuario_menus_admin` (`id_usuario`, `id_menu`, `puede_ver`, `puede_editar`)
SELECT u.id_usuario, m.id_menu, 1, 1
  FROM `usuario` u
  JOIN `menus_admin` m ON m.current_page = 'repartidores_horarios' AND m.estado = 'activo'
 WHERE u.rol = 'admin' AND u.estado = 'activo';

INSERT IGNORE INTO `usuario_menus_admin` (`id_usuario`, `id_menu`, `puede_ver`, `puede_editar`)
SELECT u.id_usuario, m.id_menu, 1, 1
  FROM `usuario` u
  JOIN `menus_admin` m ON m.current_page = 'repartidores_horarios' AND m.estado = 'activo'
 WHERE u.rol = 'repartidor' AND u.estado = 'activo';

COMMIT;

-- ============================================================
-- ROLLBACK manual
-- DELETE uma FROM usuario_menus_admin uma
--   JOIN menus_admin m ON m.id_menu = uma.id_menu
--  WHERE m.current_page = 'repartidores_horarios';
-- DELETE FROM menus_admin_giros
--  WHERE id_menu IN (SELECT id_menu FROM menus_admin WHERE current_page = 'repartidores_horarios');
-- DELETE FROM menus_admin WHERE current_page = 'repartidores_horarios';
-- DROP TABLE IF EXISTS repartidores_horarios;
-- ============================================================
