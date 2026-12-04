-- Distritos de la provincia de Chincha (ubigeo)
INSERT INTO `distritos` (`id_distrito`, `id_provincia`, `nombre`) VALUES
(2, 1, 'CHINCHA BAJA'),
(3, 1, 'EL CARMEN'),
(4, 1, 'GROCIO PRADO'),
(5, 1, 'PUEBLO NUEVO'),
(6, 1, 'SAN PEDRO DE HUACARPANA'),
(7, 1, 'SUNAMPE'),
(8, 1, 'TAMBO DE MORA'),
(9, 1, 'ALTO LARAN')
ON DUPLICATE KEY UPDATE `nombre` = VALUES(`nombre`);

-- Menús del portal público
INSERT INTO `menus_portal` (`nombre`, `seccion`, `url`, `orden`, `estado`) VALUES
('Directorio', 'directorio', 'directorio.php', 2, 'activo'),
('Guía Turística', 'guia_turistica', 'guia_turistica.php', 8, 'activo'),
('Eventos Locales', 'eventos_locales', 'eventos_locales.php', 9, 'activo'),
('Historia', 'historia_chincha', 'historia_chincha.php', 10, 'activo'),
('Afíliate', 'suscribe_afiliado', 'suscribe_afiliado.php', 11, 'activo'),
('Comunidad', 'comunidad', 'comunidad.php', 12, 'activo'),
('Noticias', 'noticias', 'noticias.php', 13, 'activo')
ON DUPLICATE KEY UPDATE `nombre` = VALUES(`nombre`), `url` = VALUES(`url`), `estado` = VALUES(`estado`);

-- Menús admin
INSERT INTO `menus_admin` (`nombre`, `url`, `current_page`, `icono`, `orden`, `estado`) VALUES
('Afiliados Directorio', '../afiliados/afiliados.php', 'afiliados_dir', 'fas fa-store', 28, 'activo'),
('Planes Directorio', '../directorio_planes/directorio_planes.php', 'directorio_planes', 'fas fa-tags', 29, 'activo'),
('Solicitudes Afiliados', '../directorio_solicitudes/directorio_solicitudes.php', 'directorio_solicitudes', 'fas fa-inbox', 30, 'activo'),
('Eventos Locales', '../eventos_locales/eventos_locales.php', 'eventos_locales', 'fas fa-calendar-week', 31, 'activo'),
('Guía Turística', '../guia_turistica/guia_turistica.php', 'guia_turistica', 'fas fa-map-marked-alt', 32, 'activo'),
('Contenido Páginas', '../contenido_pagina/contenido_pagina.php', 'contenido_pagina', 'fas fa-file-alt', 33, 'activo');
