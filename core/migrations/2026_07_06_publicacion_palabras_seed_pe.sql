-- Seed palabras prohibidas (español / Perú) para directorio_publicacion_palabra
-- Aplicar con: php core/migrations/apply_publicacion_palabras_seed_pe.php
-- Idempotente vía INSERT IGNORE (UNIQUE termino)

START TRANSACTION;

-- El listado completo se mantiene en apply_publicacion_palabras_seed_pe.php
-- para facilitar mantenimiento y normalización.

COMMIT;
