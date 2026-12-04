<?php
declare(strict_types=1);

/**
 * Idempotente: columnas de Festividades en evento_local + menú portal /festividades.
 */
require __DIR__ . '/../db.php';
require_once __DIR__ . '/../../includes/cache_helper.php';

date_default_timezone_set('America/Lima');

header('Content-Type: application/json; charset=utf-8');

function evento_local_festividades_column_exists(PDO $pdo, string $column): bool
{
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
    );
    $st->execute(['evento_local', $column]);
    return (int) $st->fetchColumn() > 0;
}

function evento_local_festividades_index_exists(PDO $pdo, string $index): bool
{
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.STATISTICS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?'
    );
    $st->execute(['evento_local', $index]);
    return (int) $st->fetchColumn() > 0;
}

try {
    $pdo->exec('SET NAMES utf8mb4');

    $stTable = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.tables
         WHERE table_schema = DATABASE() AND table_name = ?'
    );
    $stTable->execute(['evento_local']);
    if ((int) $stTable->fetchColumn() === 0) {
        throw new RuntimeException('No existe la tabla evento_local');
    }

    if (!evento_local_festividades_column_exists($pdo, 'es_festividad')) {
        $pdo->exec(
            'ALTER TABLE `evento_local`
             ADD COLUMN `es_festividad` TINYINT(1) NOT NULL DEFAULT 0 AFTER `estado`'
        );
    }
    if (!evento_local_festividades_column_exists($pdo, 'mes')) {
        $after = evento_local_festividades_column_exists($pdo, 'es_festividad') ? 'es_festividad' : 'estado';
        $pdo->exec(
            'ALTER TABLE `evento_local`
             ADD COLUMN `mes` TINYINT UNSIGNED DEFAULT NULL AFTER `' . $after . '`'
        );
    }
    if (!evento_local_festividades_column_exists($pdo, 'dia')) {
        $after = evento_local_festividades_column_exists($pdo, 'mes') ? 'mes' : 'estado';
        $pdo->exec(
            'ALTER TABLE `evento_local`
             ADD COLUMN `dia` TINYINT UNSIGNED DEFAULT NULL AFTER `' . $after . '`'
        );
    }
    if (!evento_local_festividades_index_exists($pdo, 'idx_evento_festividad_fecha')) {
        $pdo->exec(
            'ALTER TABLE `evento_local`
             ADD KEY `idx_evento_festividad_fecha` (`es_festividad`, `mes`, `dia`)'
        );
    }

    $stTable->execute(['menus_portal']);
    $menuMsg = 'sin menú portal';
    if ((int) $stTable->fetchColumn() > 0) {
        $st = $pdo->prepare('SELECT COUNT(*) FROM menus_portal WHERE seccion = ?');
        $st->execute(['festividades']);
        if ((int) $st->fetchColumn() === 0) {
            $ordenEventos = 0;
            $stEv = $pdo->query(
                "SELECT orden FROM menus_portal WHERE seccion = 'eventos_locales' LIMIT 1"
            );
            if ($stEv) {
                $ordenEventos = (int) $stEv->fetchColumn();
            }
            $orden = $ordenEventos > 0 ? $ordenEventos + 1 : ((int) $pdo->query(
                'SELECT COALESCE(MAX(orden), 0) + 1 FROM menus_portal'
            )->fetchColumn());
            $pdo->prepare(
                'UPDATE menus_portal SET orden = orden + 1 WHERE orden >= ? AND seccion <> ?'
            )->execute([$orden, 'festividades']);
            $pdo->prepare(
                "INSERT INTO menus_portal (nombre, seccion, url, orden, estado)
                 VALUES ('Festividades', 'festividades', '/festividades', ?, 'activo')"
            )->execute([$orden]);
            $menuMsg = 'menú Festividades creado';
        } else {
            $pdo->prepare(
                "UPDATE menus_portal
                 SET nombre = 'Festividades', url = '/festividades', estado = 'activo'
                 WHERE seccion = 'festividades'"
            )->execute();
            $menuMsg = 'menú Festividades ya existía (actualizado)';
        }
        cache_delete('menus_portal_activos:v1');
    }

    echo json_encode([
        'ok' => true,
        'msg' => 'Festividades listas (' . $menuMsg . ')',
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('apply_evento_local_festividades: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
