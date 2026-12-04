-- Imágenes de publicaciones: carpeta por periodo YYYYMM según fecha_publicacion
-- Ejemplo: img/publicaciones/202606/pub_xxx.webp
--
-- Ejecutar también el script PHP para mover archivos existentes:
--   C:\xampp\php\php.exe core\migrations\apply_directorio_publicacion_imagen_periodo.php
--
-- No altera estructura de tablas; solo documenta la convención de rutas en directorio_publicacion.imagen

START TRANSACTION;

-- Las rutas válidas pasan a ser:
--   img/publicaciones/YYYYMM/nombre.webp  (nuevo)
--   img/publicaciones/nombre.webp         (legacy, migrar con script PHP)

COMMIT;

-- ROLLBACK (manual):
-- Revertir rutas y archivos solo con backup; no hay cambios DDL.
