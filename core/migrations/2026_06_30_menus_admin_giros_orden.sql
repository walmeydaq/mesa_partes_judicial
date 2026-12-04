-- Orden de menú admin por giro (1..n dentro de cada giro)
ALTER TABLE `menus_admin_giros`
  ADD COLUMN `orden` INT NOT NULL DEFAULT 0 AFTER `id_giro`;
