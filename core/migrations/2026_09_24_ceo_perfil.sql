-- Perfil editable de /ceo (solo bloque hero: nombre, lead, intro, chips).
-- Imágenes: img/ceo/ (perfil.webp, galeriaN.webp)

CREATE TABLE IF NOT EXISTS `ceo_perfil` (
  `id` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `nombre` VARCHAR(80) NOT NULL DEFAULT 'Walter Almeyda',
  `lead` VARCHAR(400) NOT NULL DEFAULT '',
  `lead_destacado` VARCHAR(160) NOT NULL DEFAULT '',
  `intro` TEXT NOT NULL,
  `intro_destacado` VARCHAR(200) NOT NULL DEFAULT '',
  `chip1` VARCHAR(120) NOT NULL DEFAULT '',
  `chip2` VARCHAR(120) NOT NULL DEFAULT '',
  `chip3` VARCHAR(120) NOT NULL DEFAULT '',
  `fecha_actualizacion` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
