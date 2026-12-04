-- Preferencias de mapa y comentarios en solicitudes de evento (cuenta / publicar_evento).
-- Aplicar con apply_evento_local_solicitud_mapa_comentarios.php (idempotente).

ALTER TABLE `evento_local_solicitud`
  ADD COLUMN `mostrar_mapa` TINYINT(1) NOT NULL DEFAULT 1 AFTER `longitud`,
  ADD COLUMN `permitir_comentarios` TINYINT(1) NOT NULL DEFAULT 0 AFTER `mostrar_mapa`;
