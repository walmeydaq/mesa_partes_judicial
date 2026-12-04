<?php
declare(strict_types=1);

/**
 * Migración idempotente: tablas ip_ban e ip_ban_evento.
 * Uso: php core/migrations/apply_ip_ban.php
 */

require __DIR__ . '/../db.php';

$pdo->exec('SET NAMES utf8mb4');
date_default_timezone_set('America/Lima');

function ip_ban_mig_table_exists(PDO $pdo, string $table): bool
{
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?'
    );
    $st->execute([$table]);
    return (int) $st->fetchColumn() > 0;
}

try {
    $sqlFile = __DIR__ . '/2026_07_26_ip_ban.sql';
    $sql = file_get_contents($sqlFile);
    if ($sql === false || trim($sql) === '') {
        throw new RuntimeException('SQL vacío o no encontrado');
    }

    if (!ip_ban_mig_table_exists($pdo, 'ip_ban') || !ip_ban_mig_table_exists($pdo, 'ip_ban_evento')) {
        $pdo->exec($sql);
        echo "Tablas ip_ban / ip_ban_evento creadas o verificadas.\n";
    } else {
        echo "Tablas ip_ban e ip_ban_evento ya existen.\n";
    }

    echo json_encode(['ok' => true, 'msg' => 'Migración ip_ban aplicada'], JSON_UNESCAPED_UNICODE) . "\n";
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => $e->getMessage()], JSON_UNESCAPED_UNICODE) . "\n";
    exit(1);
}
