<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';

$pdo->exec('SET NAMES utf8mb4');

$cols = $pdo->query("SHOW COLUMNS FROM configuracion LIKE 'url_web'")->fetch();
if (!$cols) {
    $pdo->exec(
        "ALTER TABLE `configuracion`
         ADD COLUMN `url_web` VARCHAR(255) NULL DEFAULT NULL AFTER `descripcion_web`"
    );
}

$row = $pdo->query('SELECT url_web FROM configuracion WHERE id = 1 LIMIT 1')->fetch(PDO::FETCH_ASSOC);
$current = trim((string) ($row['url_web'] ?? ''));
if ($current === '') {
    // Dominio de producción usado en OAuth Google; editable en admin.
    $pdo->prepare('UPDATE configuracion SET url_web = ? WHERE id = 1')
        ->execute(['https://chincha.pe']);
}

echo json_encode(['ok' => true, 'msg' => 'Columna url_web lista'], JSON_UNESCAPED_UNICODE);
