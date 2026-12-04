-- Extiende contenido_pagina: sección (grupo del menú público), orden e imagen.
ALTER TABLE `contenido_pagina`
  ADD COLUMN `seccion` VARCHAR(80) NOT NULL DEFAULT '' AFTER `slug`,
  ADD COLUMN `orden` INT(11) NOT NULL DEFAULT 0 AFTER `estado`,
  ADD COLUMN `imagen` VARCHAR(255) DEFAULT NULL AFTER `contenido_html`,
  ADD KEY `idx_contenido_seccion_orden` (`seccion`, `orden`, `titulo`);

UPDATE `contenido_pagina` SET `seccion` = 'historia_chincha', `orden` = 1 WHERE `slug` = 'historia_chincha';
UPDATE `contenido_pagina` SET `seccion` = 'comunidad', `orden` = 1 WHERE `slug` = 'comunidad';
