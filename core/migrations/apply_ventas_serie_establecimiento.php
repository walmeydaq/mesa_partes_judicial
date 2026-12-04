<?php
declare(strict_types=1);

/**
 * Migración: ventas usan series del establecimiento (serie_docs).
 * - Agrega ventas.id_establecimiento
 * - No altera serie_docs; tipos NV/FA/BO ya existen en tipo_docs
 */

require __DIR__ . '/../db.php';

date_default_timezone_set('America/Lima');
$pdo->exec('SET NAMES utf8mb4');

$colExists = static function (PDO $pdo, string $table, string $column): bool {
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
    );
    $st->execute([$table, $column]);
    return (int) $st->fetchColumn() > 0;
};

try {
    $changes = [];

    if (!$colExists($pdo, 'ventas', 'id_establecimiento')) {
        $pdo->exec(
            'ALTER TABLE `ventas`
             ADD COLUMN `id_establecimiento` INT(11) NULL AFTER `id_venta`,
             ADD KEY `idx_ventas_establecimiento` (`id_establecimiento`)'
        );
        $changes[] = 'ventas.id_establecimiento';
    }

    // Asegurar tipos de documento de ventas en tipo_docs (idempotente)
    $tipos = [
        ['NV', 'NOTA DE VENTA'],
        ['FA', 'FACTURA ELECTRÓNICA'],
        ['BO', 'BOLETA DE VENTA ELECTRÓNICA'],
    ];
    $ins = $pdo->prepare(
        'INSERT INTO tipo_docs (id_tipo_doc, descripcion)
         SELECT ?, ?
           FROM DUAL
          WHERE NOT EXISTS (SELECT 1 FROM tipo_docs WHERE id_tipo_doc = ?)'
    );
    foreach ($tipos as [$id, $desc]) {
        $ins->execute([$id, $desc, $id]);
        if ($ins->rowCount() > 0) {
            $changes[] = "tipo_docs.$id";
        }
    }

    echo json_encode([
        'ok' => true,
        'msg' => 'Ventas vinculadas a series de establecimiento',
        'changes' => $changes,
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
