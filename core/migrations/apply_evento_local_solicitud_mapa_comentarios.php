<?php
declare(strict_types=1);

/**
 * Idempotente: mostrar_mapa y permitir_comentarios en evento_local_solicitud.
 */
require __DIR__ . '/../db.php';

date_default_timezone_set('America/Lima');

if (PHP_SAPI !== 'cli') {
    header('Content-Type: application/json; charset=utf-8');
}

function evento_local_solicitud_mapa_comentarios_column_exists(PDO $pdo, string $column): bool
{
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
    );
    $st->execute(['evento_local_solicitud', $column]);
    return (int) $st->fetchColumn() > 0;
}

try {
    $pdo->exec('SET NAMES utf8mb4');

    $stTable = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?'
    );
    $stTable->execute(['evento_local_solicitud']);
    if ((int) $stTable->fetchColumn() === 0) {
        throw new RuntimeException('No existe la tabla evento_local_solicitud');
    }

    if (!evento_local_solicitud_mapa_comentarios_column_exists($pdo, 'mostrar_mapa')) {
        $after = evento_local_solicitud_mapa_comentarios_column_exists($pdo, 'longitud') ? 'longitud' : 'estado';
        $pdo->exec(
            'ALTER TABLE `evento_local_solicitud`
             ADD COLUMN `mostrar_mapa` TINYINT(1) NOT NULL DEFAULT 1 AFTER `' . $after . '`'
        );
    }
    if (!evento_local_solicitud_mapa_comentarios_column_exists($pdo, 'permitir_comentarios')) {
        $after = evento_local_solicitud_mapa_comentarios_column_exists($pdo, 'mostrar_mapa') ? 'mostrar_mapa' : 'estado';
        $pdo->exec(
            'ALTER TABLE `evento_local_solicitud`
             ADD COLUMN `permitir_comentarios` TINYINT(1) NOT NULL DEFAULT 0 AFTER `' . $after . '`'
        );
    }

    $msg = 'Mapa y comentarios en solicitudes de evento listos';
    echo json_encode(['ok' => true, 'msg' => $msg], JSON_UNESCAPED_UNICODE);
    if (PHP_SAPI === 'cli') {
        echo PHP_EOL;
    }
} catch (Throwable $e) {
    error_log('apply_evento_local_solicitud_mapa_comentarios: ' . $e->getMessage());
    if (PHP_SAPI !== 'cli') {
        http_response_code(500);
    }
    echo json_encode(['ok' => false, 'msg' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
    if (PHP_SAPI === 'cli') {
        echo PHP_EOL;
        exit(1);
    }
}
