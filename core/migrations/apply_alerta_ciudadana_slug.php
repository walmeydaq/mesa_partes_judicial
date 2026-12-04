<?php
declare(strict_types=1);

/**
 * Migración idempotente: columna slug en alerta_ciudadana + backfill.
 * Uso: php core/migrations/apply_alerta_ciudadana_slug.php
 */

require __DIR__ . '/../db.php';
require_once __DIR__ . '/../../includes/alerta_ciudadana_helper.php';

$pdo->exec('SET NAMES utf8mb4');
date_default_timezone_set('America/Lima');

function ac_slug_col_exists(PDO $pdo, string $column): bool
{
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = \'alerta_ciudadana\'
           AND COLUMN_NAME = ?'
    );
    $st->execute([$column]);
    return (int) $st->fetchColumn() > 0;
}

try {
    if (!ac_slug_col_exists($pdo, 'slug')) {
        $sql = file_get_contents(__DIR__ . '/2026_07_26_alerta_ciudadana_slug.sql');
        if ($sql === false || trim($sql) === '') {
            throw new RuntimeException('SQL vacío o no encontrado');
        }
        $pdo->exec($sql);
        echo "Columna slug agregada.\n";
    } else {
        echo "Columna slug ya existe.\n";
    }

    $st = $pdo->query(
        'SELECT id_alerta, tipo, descripcion, slug FROM alerta_ciudadana
         WHERE slug IS NULL OR slug = \'\''
    );
    $rows = $st ? ($st->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
    $updated = 0;
    foreach ($rows as $row) {
        $id = (int) ($row['id_alerta'] ?? 0);
        if ($id <= 0) {
            continue;
        }
        $slug = alerta_ciudadana_asignar_slug(
            $pdo,
            $id,
            (string) ($row['tipo'] ?? ''),
            (string) ($row['descripcion'] ?? '')
        );
        if ($slug !== '') {
            $updated++;
        }
    }

    echo json_encode([
        'ok' => true,
        'msg' => 'Slug alerta_ciudadana listo',
        'backfill' => $updated,
    ], JSON_UNESCAPED_UNICODE) . "\n";
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => $e->getMessage()], JSON_UNESCAPED_UNICODE) . "\n";
    exit(1);
}
