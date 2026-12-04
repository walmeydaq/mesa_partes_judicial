-- Corregir acentos y duplicados (encoding UTF-8)
SET NAMES utf8mb4;

-- Eliminar menús duplicados del directorio (conservar el id más bajo)
DELETE FROM menus_portal
WHERE id_menu IN (15, 16, 17, 18, 19, 20, 21);

-- Corregir nombres con acentos
UPDATE menus_portal SET nombre = 'Catálogo' WHERE seccion = 'catalogo';
UPDATE menus_portal SET nombre = 'Contáctanos' WHERE seccion = 'contacto';
UPDATE menus_portal SET nombre = 'Guía Turística' WHERE seccion = 'guia_turistica';
UPDATE menus_portal SET nombre = 'Afíliate' WHERE seccion = 'suscribe_afiliado';

UPDATE directorio_rubro SET nombre = 'Diversión' WHERE slug = 'diversion';

UPDATE menus_admin SET nombre = 'Guía Turística' WHERE current_page = 'guia_turistica';
UPDATE menus_admin SET nombre = 'Contenido Páginas' WHERE current_page = 'contenido_pagina';

UPDATE contenido_pagina SET titulo = 'Historia de Chincha', meta_titulo = 'Historia de Chincha | Directorio Chincha'
WHERE slug = 'historia_chincha';
