<?php
/**
 * Purga valores históricos de culqi_token en pedido y credito_recarga.
 * El código deja de persistir el token; solo se conservan charge_id / referencia.
 */
declare(strict_types=1);

require_once __DIR__ . '/../db.php';

$pdo->exec('SET NAMES utf8mb4');

function purge_culqi_col_exists(PDO $pdo, string $table, string $column): bool
{
    $st = $pdo->prepare(
        'SELECT 1 FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?
         LIMIT 1'
    );
    $st->execute([$table, $column]);

    return (bool) $st->fetchColumn();
}

$purged = [];

if (purge_culqi_col_exists($pdo, 'pedido', 'culqi_token')) {
    $n = $pdo->exec('UPDATE `pedido` SET `culqi_token` = NULL WHERE `culqi_token` IS NOT NULL');
    $purged['pedido'] = (int) $n;
}

if (purge_culqi_col_exists($pdo, 'credito_recarga', 'culqi_token')) {
    $n = $pdo->exec('UPDATE `credito_recarga` SET `culqi_token` = NULL WHERE `culqi_token` IS NOT NULL');
    $purged['credito_recarga'] = (int) $n;
}

echo json_encode([
    'ok' => true,
    'msg' => 'culqi_token purgado (NULL) donde existía',
    'rows' => $purged,
], JSON_UNESCAPED_UNICODE);
