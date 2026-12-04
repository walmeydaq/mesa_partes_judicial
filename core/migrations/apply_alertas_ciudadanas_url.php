<?php
declare(strict_types=1);

/**
 * Migración idempotente: menus_portal.url /alertas → /alertas_ciudadanas
 * Uso: php core/migrations/apply_alertas_ciudadanas_url.php
 */

require __DIR__ . '/../db.php';

$pdo->exec('SET NAMES utf8mb4');
date_default_timezone_set('America/Lima');

try {
    $st = $pdo->prepare(
        "UPDATE `menus_portal`
            SET `url` = '/alertas_ciudadanas'
          WHERE `seccion` = 'alertas_ciudadanas'
             OR `url` = '/alertas'"
    );
    $st->execute();
    $n = $st->rowCount();

    echo json_encode([
        'ok' => true,
        'msg' => 'menus_portal actualizado a /alertas_ciudadanas',
        'rows' => $n,
    ], JSON_UNESCAPED_UNICODE) . "\n";
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => $e->getMessage()], JSON_UNESCAPED_UNICODE) . "\n";
    exit(1);
}
