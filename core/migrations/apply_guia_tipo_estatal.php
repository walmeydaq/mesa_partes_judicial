<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';

$pdo->exec("SET NAMES utf8mb4");

$col = $pdo->query("SHOW COLUMNS FROM guia_punto LIKE 'tipo'")->fetch(PDO::FETCH_ASSOC);
$type = (string) ($col['Type'] ?? '');

if (stripos($type, 'estatal') === false) {
    $pdo->exec(
        "ALTER TABLE `guia_punto`
         MODIFY COLUMN `tipo` enum('arqueologico','turismo','comercial','estatal','otro') NOT NULL DEFAULT 'turismo'"
    );
}

echo json_encode(['ok' => true, 'msg' => 'Tipo estatal disponible en guia_punto'], JSON_UNESCAPED_UNICODE);
