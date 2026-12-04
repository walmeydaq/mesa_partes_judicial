-- Galería de fotos por página de contenido (Conoce Chincha, etc.)
CREATE TABLE IF NOT EXISTS `contenido_pagina_imagen` (
  `id_imagen` int(11) NOT NULL AUTO_INCREMENT,
  `id_contenido` int(11) NOT NULL,
  `url_imagen` varchar(255) NOT NULL,
  `orden` int(11) NOT NULL DEFAULT 0,
  `estado` enum('activo','inactivo') NOT NULL DEFAULT 'activo',
  `fecha_registro` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_imagen`),
  KEY `idx_contenido_pagina_imagen_contenido` (`id_contenido`, `orden`),
  CONSTRAINT `fk_contenido_pagina_imagen_contenido`
    FOREIGN KEY (`id_contenido`) REFERENCES `contenido_pagina` (`id_contenido`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Migrar imagen principal existente a la galería (si aún no está)
INSERT INTO `contenido_pagina_imagen` (`id_contenido`, `url_imagen`, `orden`, `estado`)
SELECT c.`id_contenido`, c.`imagen`, 1, 'activo'
FROM `contenido_pagina` c
WHERE c.`imagen` IS NOT NULL
  AND c.`imagen` <> ''
  AND NOT EXISTS (
    SELECT 1 FROM `contenido_pagina_imagen` g
    WHERE g.`id_contenido` = c.`id_contenido` AND g.`url_imagen` = c.`imagen`
  );
