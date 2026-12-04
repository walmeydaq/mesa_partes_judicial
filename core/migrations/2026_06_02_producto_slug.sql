ALTER TABLE `producto`
  ADD COLUMN `slug` VARCHAR(180) NULL AFTER `nombre`;

UPDATE `producto`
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

UPDATE `producto`
SET `slug` = REPLACE(`slug`, '&', ' y ');
UPDATE `producto`
SET `slug` = REPLACE(`slug`, '@', ' ');
UPDATE `producto`
SET `slug` = REPLACE(`slug`, '/', ' ');
UPDATE `producto`
SET `slug` = REPLACE(`slug`, '\\', ' ');
UPDATE `producto`
SET `slug` = REPLACE(`slug`, '.', ' ');
UPDATE `producto`
SET `slug` = REPLACE(`slug`, ',', ' ');
UPDATE `producto`
SET `slug` = REPLACE(`slug`, ':', ' ');
UPDATE `producto`
SET `slug` = REPLACE(`slug`, ';', ' ');
UPDATE `producto`
SET `slug` = REPLACE(`slug`, '(', ' ');
UPDATE `producto`
SET `slug` = REPLACE(`slug`, ')', ' ');
UPDATE `producto`
SET `slug` = REPLACE(`slug`, '[', ' ');
UPDATE `producto`
SET `slug` = REPLACE(`slug`, ']', ' ');
UPDATE `producto`
SET `slug` = REPLACE(`slug`, '{', ' ');
UPDATE `producto`
SET `slug` = REPLACE(`slug`, '}', ' ');
UPDATE `producto`
SET `slug` = REPLACE(`slug`, '"', ' ');
UPDATE `producto`
SET `slug` = REPLACE(`slug`, '''', ' ');
UPDATE `producto`
SET `slug` = REPLACE(`slug`, '!', ' ');
UPDATE `producto`
SET `slug` = REPLACE(`slug`, '?', ' ');
UPDATE `producto`
SET `slug` = REPLACE(`slug`, '%', ' ');
UPDATE `producto`
SET `slug` = REPLACE(`slug`, '+', ' ');
UPDATE `producto`
SET `slug` = REPLACE(`slug`, '=', ' ');
UPDATE `producto`
SET `slug` = REPLACE(`slug`, '#', ' ');
UPDATE `producto`
SET `slug` = REPLACE(`slug`, '*', ' ');
UPDATE `producto`
SET `slug` = REPLACE(`slug`, '|', ' ');
UPDATE `producto`
SET `slug` = REPLACE(`slug`, '<', ' ');
UPDATE `producto`
SET `slug` = REPLACE(`slug`, '>', ' ');
UPDATE `producto`
SET `slug` = REPLACE(`slug`, '  ', ' ');
UPDATE `producto`
SET `slug` = REPLACE(`slug`, ' ', '-');
UPDATE `producto`
SET `slug` = REPLACE(`slug`, '--', '-');
UPDATE `producto`
SET `slug` = TRIM(BOTH '-' FROM `slug`);

UPDATE `producto`
SET `slug` = CONCAT('producto-', `id_producto`)
WHERE `slug` IS NULL OR `slug` = '';

UPDATE `producto` p
JOIN (
  SELECT p1.id_producto,
         CONCAT(p1.slug, '-', (
           SELECT COUNT(*)
           FROM `producto` p2
           WHERE p2.slug = p1.slug
             AND p2.id_producto < p1.id_producto
         )) AS slug_unico
  FROM `producto` p1
  WHERE EXISTS (
    SELECT 1
    FROM `producto` p3
    WHERE p3.slug = p1.slug
      AND p3.id_producto < p1.id_producto
  )
) x ON x.id_producto = p.id_producto
SET p.slug = x.slug_unico;

ALTER TABLE `producto`
  ADD UNIQUE KEY `uq_producto_slug` (`slug`);
