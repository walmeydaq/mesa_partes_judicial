-- Renombrar módulo Historia de Chincha → Conoce Chincha
-- Sección/slug público: historia_chincha → conoce_chincha
-- Actualiza contenido_pagina y menus_portal (idempotente vía apply_*.php)

UPDATE `contenido_pagina`
SET `seccion` = 'conoce_chincha'
WHERE `seccion` = 'historia_chincha';

UPDATE `contenido_pagina`
SET `slug` = 'conoce_chincha'
WHERE `slug` = 'historia_chincha';

UPDATE `contenido_pagina`
SET
  `titulo` = CASE
    WHEN `titulo` = 'Historia de Chincha' THEN 'Conoce Chincha'
    ELSE `titulo`
  END,
  `meta_titulo` = CASE
    WHEN `meta_titulo` LIKE 'Historia de Chincha%' THEN REPLACE(`meta_titulo`, 'Historia de Chincha', 'Conoce Chincha')
    ELSE `meta_titulo`
  END
WHERE `seccion` = 'conoce_chincha'
  AND (
    `titulo` = 'Historia de Chincha'
    OR `meta_titulo` LIKE 'Historia de Chincha%'
  );

UPDATE `menus_portal`
SET
  `nombre` = 'Conoce Chincha',
  `seccion` = 'conoce_chincha',
  `url` = '/conoce_chincha'
WHERE `url` IN ('/historia_chincha', 'historia_chincha.php', '/historia_chincha.php', 'historia_chincha')
   OR `seccion` = 'historia_chincha';
