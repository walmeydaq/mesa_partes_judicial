ALTER TABLE `guia_punto`
  MODIFY COLUMN `tipo` enum('arqueologico','turismo','comercial','estatal','otro') NOT NULL DEFAULT 'turismo';
