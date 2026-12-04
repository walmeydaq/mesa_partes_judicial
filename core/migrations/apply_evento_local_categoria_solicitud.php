<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';

$pdo->exec("SET NAMES utf8mb4");

$col = (int) $pdo->query(
    "SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME = 'evento_local_solicitud'
       AND COLUMN_NAME = 'id_categoria'"
)->fetchColumn();

if ($col === 0) {
    $pdo->exec(
        'ALTER TABLE `evento_local_solicitud`
         ADD COLUMN `id_categoria` INT(11) DEFAULT NULL AFTER `descripcion`,
         ADD KEY `idx_evt_sol_categoria` (`id_categoria`)'
    );
}

echo json_encode(['ok' => true, 'msg' => 'Columna id_categoria en solicitudes de evento aplicada'], JSON_UNESCAPED_UNICODE);
