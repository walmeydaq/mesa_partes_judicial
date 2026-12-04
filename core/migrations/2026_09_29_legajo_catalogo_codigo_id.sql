-- El código de los catálogos de legajo pasa a ser el id.
-- No toca tipo_documento: EX, CA, LG y LF son siglas del trámite.

UPDATE `distrito_judicial` SET `codigo` = CONCAT('~', `id`);
UPDATE `distrito_judicial` SET `codigo` = CAST(`id` AS CHAR);

UPDATE `organo_judicial` SET `codigo` = CONCAT('~', `id`);
UPDATE `organo_judicial` SET `codigo` = CAST(`id` AS CHAR);

UPDATE `especialidad` SET `codigo` = CONCAT('~', `id`);
UPDATE `especialidad` SET `codigo` = CAST(`id` AS CHAR);

UPDATE `materia` SET `codigo` = CONCAT('~', `id`);
UPDATE `materia` SET `codigo` = CAST(`id` AS CHAR);

UPDATE `via_procedimental` SET `codigo` = CONCAT('~', `id`);
UPDATE `via_procedimental` SET `codigo` = CAST(`id` AS CHAR);

UPDATE `area_trabajo` SET `codigo` = CONCAT('~', `id`);
UPDATE `area_trabajo` SET `codigo` = CAST(`id` AS CHAR);

UPDATE `cargo` SET `codigo` = CONCAT('~', `id`);
UPDATE `cargo` SET `codigo` = CAST(`id` AS CHAR);
