<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';

$pdo->exec("SET NAMES utf8mb4");

$col = $pdo->query("SHOW COLUMNS FROM guia_punto LIKE 'visitas'")->fetch();
if (!$col) {
    $pdo->exec('ALTER TABLE `guia_punto` ADD COLUMN `visitas` INT(10) UNSIGNED NOT NULL DEFAULT 0 AFTER `estado`');
}

$pdo->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS `guia_punto_visita_historial` (
  `id_historial` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_punto` INT(11) NOT NULL,
  `id_usuario` BIGINT(20) UNSIGNED DEFAULT NULL,
  `ip` VARCHAR(45) NOT NULL,
  `fecha_visita` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_historial`),
  KEY `idx_gpv_usuario_fecha` (`id_usuario`, `fecha_visita`),
  KEY `idx_gpv_punto` (`id_punto`),
  KEY `idx_gpv_fecha` (`fecha_visita`),
  KEY `idx_gpv_usuario_punto_fecha` (`id_usuario`, `id_punto`, `fecha_visita`),
  KEY `idx_gpv_ip_punto_fecha` (`ip`, `id_punto`, `fecha_visita`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
SQL
);

$fkPunto = $pdo->query(
    "SELECT COUNT(*) FROM information_schema.table_constraints
     WHERE table_schema = DATABASE()
       AND table_name = 'guia_punto_visita_historial'
       AND constraint_name = 'fk_gpv_punto'"
)->fetchColumn();
if (!(int) $fkPunto) {
    try {
        $pdo->exec(
            'ALTER TABLE `guia_punto_visita_historial`
             ADD CONSTRAINT `fk_gpv_punto`
             FOREIGN KEY (`id_punto`) REFERENCES `guia_punto`(`id_punto`)
             ON DELETE CASCADE ON UPDATE CASCADE'
        );
    } catch (Throwable $e) {
        error_log('apply_guia_punto_visitas fk_gpv_punto: ' . $e->getMessage());
    }
}

$fkUsuario = $pdo->query(
    "SELECT COUNT(*) FROM information_schema.table_constraints
     WHERE table_schema = DATABASE()
       AND table_name = 'guia_punto_visita_historial'
       AND constraint_name = 'fk_gpv_usuario'"
)->fetchColumn();
if (!(int) $fkUsuario) {
    try {
        $pdo->exec(
            'ALTER TABLE `guia_punto_visita_historial`
             ADD CONSTRAINT `fk_gpv_usuario`
             FOREIGN KEY (`id_usuario`) REFERENCES `usuario`(`id_usuario`)
             ON DELETE SET NULL ON UPDATE CASCADE'
        );
    } catch (Throwable $e) {
        error_log('apply_guia_punto_visitas fk_gpv_usuario: ' . $e->getMessage());
    }
}

echo json_encode(['ok' => true, 'msg' => 'Visitas guia_punto listas'], JSON_UNESCAPED_UNICODE);
