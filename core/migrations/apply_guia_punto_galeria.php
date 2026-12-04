<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';

$pdo->exec("SET NAMES utf8mb4");

$sql = <<<'SQL'
CREATE TABLE IF NOT EXISTS `guia_punto_galeria` (
  `id_galeria` int(11) NOT NULL AUTO_INCREMENT,
  `id_punto` int(11) NOT NULL,
  `url_imagen` varchar(255) NOT NULL,
  `orden` int(11) NOT NULL DEFAULT 0,
  `estado` enum('activo','inactivo') NOT NULL DEFAULT 'activo',
  `fecha_registro` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_galeria`),
  KEY `idx_guia_galeria_punto` (`id_punto`),
  CONSTRAINT `fk_guia_galeria_punto` FOREIGN KEY (`id_punto`) REFERENCES `guia_punto` (`id_punto`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
SQL;

try {
    $pdo->exec($sql);
} catch (Throwable $e) {
    echo json_encode(['ok' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
    exit(1);
}

$dirMain = __DIR__ . '/../../img/guia_turistica';
$dirGal = $dirMain . '/galeria';
foreach ([$dirMain, $dirGal] as $d) {
    if (!is_dir($d)) {
        mkdir($d, 0755, true);
    }
}

echo json_encode(['ok' => true, 'msg' => 'Tabla guia_punto_galeria lista'], JSON_UNESCAPED_UNICODE);
