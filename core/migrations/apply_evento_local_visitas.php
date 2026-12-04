<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';

$pdo->exec("SET NAMES utf8mb4");

$col = $pdo->query("SHOW COLUMNS FROM evento_local LIKE 'visitas'")->fetch();
if (!$col) {
    $pdo->exec('ALTER TABLE `evento_local` ADD COLUMN `visitas` INT(10) UNSIGNED NOT NULL DEFAULT 0 AFTER `estado`');
}

$pdo->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS `evento_local_visita_historial` (
  `id_historial` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_evento` INT(11) NOT NULL,
  `id_usuario` BIGINT(20) UNSIGNED DEFAULT NULL,
  `ip` VARCHAR(45) NOT NULL,
  `fecha_visita` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_historial`),
  KEY `idx_evh_usuario_fecha` (`id_usuario`, `fecha_visita`),
  KEY `idx_evh_evento` (`id_evento`),
  KEY `idx_evh_fecha` (`fecha_visita`),
  KEY `idx_evh_usuario_evento_fecha` (`id_usuario`, `id_evento`, `fecha_visita`),
  KEY `idx_evh_ip_evento_fecha` (`ip`, `id_evento`, `fecha_visita`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
SQL
);

$fkEvento = $pdo->query(
    "SELECT COUNT(*) FROM information_schema.table_constraints
     WHERE table_schema = DATABASE()
       AND table_name = 'evento_local_visita_historial'
       AND constraint_name = 'fk_evh_evento'"
)->fetchColumn();
if (!(int) $fkEvento) {
    try {
        $pdo->exec(
            'ALTER TABLE `evento_local_visita_historial`
             ADD CONSTRAINT `fk_evh_evento`
             FOREIGN KEY (`id_evento`) REFERENCES `evento_local`(`id_evento`)
             ON DELETE CASCADE ON UPDATE CASCADE'
        );
    } catch (Throwable $e) {
        error_log('apply_evento_local_visitas fk_evh_evento: ' . $e->getMessage());
    }
}

$fkUsuario = $pdo->query(
    "SELECT COUNT(*) FROM information_schema.table_constraints
     WHERE table_schema = DATABASE()
       AND table_name = 'evento_local_visita_historial'
       AND constraint_name = 'fk_evh_usuario'"
)->fetchColumn();
if (!(int) $fkUsuario) {
    try {
        $pdo->exec(
            'ALTER TABLE `evento_local_visita_historial`
             ADD CONSTRAINT `fk_evh_usuario`
             FOREIGN KEY (`id_usuario`) REFERENCES `usuario`(`id_usuario`)
             ON DELETE SET NULL ON UPDATE CASCADE'
        );
    } catch (Throwable $e) {
        error_log('apply_evento_local_visitas fk_evh_usuario: ' . $e->getMessage());
    }
}

echo json_encode(['ok' => true, 'msg' => 'Visitas evento_local listas'], JSON_UNESCAPED_UNICODE);
