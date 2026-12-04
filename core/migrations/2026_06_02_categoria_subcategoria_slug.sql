ALTER TABLE `categoria`
  ADD COLUMN `slug` VARCHAR(180) NULL AFTER `nombre`;

ALTER TABLE `subcategoria`
  ADD COLUMN `slug` VARCHAR(180) NULL AFTER `nombre`;

UPDATE `categoria`
SET `slug` = LOWER(TRIM(BOTH '-' FROM
  REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(
  REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(
  REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(
  REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(
    `nombre`,
    'Á', 'a'), 'À', 'a'), 'Ä', 'a'), 'Â', 'a'),
    'á', 'a'), 'à', 'a'), 'ä', 'a'), 'â', 'a'),
    'É', 'e'), 'È', 'e'), 'Ë', 'e'), 'Ê', 'e'),
    'é', 'e'), 'è', 'e'), 'ë', 'e'), 'ê', 'e'),
    'Í', 'i'), 'Ì', 'i'), 'Ï', 'i'), 'Î', 'i'),
    'í', 'i'), 'ì', 'i'), 'ï', 'i'), 'î', 'i'),
    'Ó', 'o'), 'Ò', 'o'), 'Ö', 'o'), 'Ô', 'o'),
    'ó', 'o'), 'ò', 'o'), 'ö', 'o'), 'ô', 'o'),
    'Ú', 'u'), 'Ù', 'u'), 'Ü', 'u'), 'Û', 'u'),
    'ú', 'u'), 'ù', 'u'), 'ü', 'u'), 'û', 'u')
))
WHERE `slug` IS NULL;

UPDATE `subcategoria`
SET `slug` = LOWER(TRIM(BOTH '-' FROM
  REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(
  REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(
  REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(
  REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(
    `nombre`,
    'Á', 'a'), 'À', 'a'), 'Ä', 'a'), 'Â', 'a'),
    'á', 'a'), 'à', 'a'), 'ä', 'a'), 'â', 'a'),
    'É', 'e'), 'È', 'e'), 'Ë', 'e'), 'Ê', 'e'),
    'é', 'e'), 'è', 'e'), 'ë', 'e'), 'ê', 'e'),
    'Í', 'i'), 'Ì', 'i'), 'Ï', 'i'), 'Î', 'i'),
    'í', 'i'), 'ì', 'i'), 'ï', 'i'), 'î', 'i'),
    'Ó', 'o'), 'Ò', 'o'), 'Ö', 'o'), 'Ô', 'o'),
    'ó', 'o'), 'ò', 'o'), 'ö', 'o'), 'ô', 'o'),
    'Ú', 'u'), 'Ù', 'u'), 'Ü', 'u'), 'Û', 'u'),
    'ú', 'u'), 'ù', 'u'), 'ü', 'u'), 'û', 'u')
))
WHERE `slug` IS NULL;

UPDATE `categoria` SET `slug` = REPLACE(`slug`, '&', ' y ');
UPDATE `categoria` SET `slug` = REPLACE(`slug`, '.', ' ');
UPDATE `categoria` SET `slug` = REPLACE(`slug`, ',', ' ');
UPDATE `categoria` SET `slug` = REPLACE(`slug`, '/', ' ');
UPDATE `categoria` SET `slug` = REPLACE(`slug`, '\\', ' ');
UPDATE `categoria` SET `slug` = REPLACE(`slug`, '-', ' ');
UPDATE `categoria` SET `slug` = REPLACE(`slug`, '  ', ' ');
UPDATE `categoria` SET `slug` = REPLACE(`slug`, ' ', '-');
UPDATE `categoria` SET `slug` = REPLACE(`slug`, '--', '-');
UPDATE `categoria` SET `slug` = TRIM(BOTH '-' FROM `slug`);
UPDATE `categoria` SET `slug` = CONCAT('categoria-', `id_categoria`) WHERE `slug` IS NULL OR `slug` = '';

UPDATE `subcategoria` SET `slug` = REPLACE(`slug`, '&', ' y ');
UPDATE `subcategoria` SET `slug` = REPLACE(`slug`, '.', ' ');
UPDATE `subcategoria` SET `slug` = REPLACE(`slug`, ',', ' ');
UPDATE `subcategoria` SET `slug` = REPLACE(`slug`, '/', ' ');
UPDATE `subcategoria` SET `slug` = REPLACE(`slug`, '\\', ' ');
UPDATE `subcategoria` SET `slug` = REPLACE(`slug`, '-', ' ');
UPDATE `subcategoria` SET `slug` = REPLACE(`slug`, '  ', ' ');
UPDATE `subcategoria` SET `slug` = REPLACE(`slug`, ' ', '-');
UPDATE `subcategoria` SET `slug` = REPLACE(`slug`, '--', '-');
UPDATE `subcategoria` SET `slug` = TRIM(BOTH '-' FROM `slug`);
UPDATE `subcategoria` SET `slug` = CONCAT('subcategoria-', `id_subcategoria`) WHERE `slug` IS NULL OR `slug` = '';

UPDATE `categoria` c
JOIN (
  SELECT c1.id_categoria,
         CONCAT(c1.slug, '-', (
           SELECT COUNT(*)
           FROM `categoria` c2
           WHERE c2.slug = c1.slug
             AND c2.id_categoria < c1.id_categoria
         )) AS slug_unico
  FROM `categoria` c1
  WHERE EXISTS (
    SELECT 1
    FROM `categoria` c3
    WHERE c3.slug = c1.slug
      AND c3.id_categoria < c1.id_categoria
  )
) x ON x.id_categoria = c.id_categoria
SET c.slug = x.slug_unico;

UPDATE `subcategoria` s
JOIN (
  SELECT s1.id_subcategoria, s1.id_categoria,
         CONCAT(s1.slug, '-', (
           SELECT COUNT(*)
           FROM `subcategoria` s2
           WHERE s2.id_categoria = s1.id_categoria
             AND s2.slug = s1.slug
             AND s2.id_subcategoria < s1.id_subcategoria
         )) AS slug_unico
  FROM `subcategoria` s1
  WHERE EXISTS (
    SELECT 1
    FROM `subcategoria` s3
    WHERE s3.id_categoria = s1.id_categoria
      AND s3.slug = s1.slug
      AND s3.id_subcategoria < s1.id_subcategoria
  )
) x ON x.id_subcategoria = s.id_subcategoria
SET s.slug = x.slug_unico;

ALTER TABLE `categoria`
  ADD UNIQUE KEY `uq_categoria_slug` (`slug`);

ALTER TABLE `subcategoria`
  ADD UNIQUE KEY `uq_subcategoria_categoria_slug` (`id_categoria`, `slug`);
