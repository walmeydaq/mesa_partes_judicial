<?php
declare(strict_types=1);

/**
 * Idempotente: mostrar_mapa, permitir_comentarios y tabla de comentarios.
 */
require __DIR__ . '/../db.php';

date_default_timezone_set('America/Lima');

if (PHP_SAPI !== 'cli') {
    header('Content-Type: application/json; charset=utf-8');
}

function evento_local_mapa_comentarios_column_exists(PDO $pdo, string $column): bool
{
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
    );
    $st->execute(['evento_local', $column]);
    return (int) $st->fetchColumn() > 0;
}

function evento_local_mapa_comentarios_table_exists(PDO $pdo, string $table): bool
{
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?'
    );
    $st->execute([$table]);
    return (int) $st->fetchColumn() > 0;
}

try {
    $pdo->exec('SET NAMES utf8mb4');

    if (!evento_local_mapa_comentarios_table_exists($pdo, 'evento_local')) {
        throw new RuntimeException('No existe la tabla evento_local');
    }

    if (!evento_local_mapa_comentarios_column_exists($pdo, 'mostrar_mapa')) {
        $after = evento_local_mapa_comentarios_column_exists($pdo, 'longitud') ? 'longitud' : 'estado';
        $pdo->exec(
            'ALTER TABLE `evento_local`
             ADD COLUMN `mostrar_mapa` TINYINT(1) NOT NULL DEFAULT 1 AFTER `' . $after . '`'
        );
    }
    if (!evento_local_mapa_comentarios_column_exists($pdo, 'permitir_comentarios')) {
        $after = evento_local_mapa_comentarios_column_exists($pdo, 'mostrar_mapa') ? 'mostrar_mapa' : 'estado';
        $pdo->exec(
            'ALTER TABLE `evento_local`
             ADD COLUMN `permitir_comentarios` TINYINT(1) NOT NULL DEFAULT 0 AFTER `' . $after . '`'
        );
    }

    if (!evento_local_mapa_comentarios_table_exists($pdo, 'evento_local_comentario')) {
        $pdo->exec(
            'CREATE TABLE `evento_local_comentario` (
              `id_comentario` int(11) NOT NULL AUTO_INCREMENT,
              `id_evento` int(11) NOT NULL,
              `id_usuario` bigint(20) UNSIGNED NOT NULL,
              `comentario` varchar(500) NOT NULL,
              `estado` enum(\'activo\',\'oculto\') NOT NULL DEFAULT \'activo\',
              `fecha_comentario` datetime NOT NULL DEFAULT current_timestamp(),
              PRIMARY KEY (`id_comentario`),
              KEY `idx_elc_evento_estado_fecha` (`id_evento`, `estado`, `fecha_comentario`),
              KEY `idx_elc_usuario_fecha` (`id_usuario`, `fecha_comentario`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci'
        );
    }

    $fk = $pdo->query(
        "SELECT COUNT(*) FROM information_schema.table_constraints
         WHERE table_schema = DATABASE()
           AND table_name = 'evento_local_comentario'
           AND constraint_name = 'fk_elc_evento'"
    )->fetchColumn();
    if (!(int) $fk) {
        try {
            $pdo->exec(
                'ALTER TABLE `evento_local_comentario`
                 ADD CONSTRAINT `fk_elc_evento`
                 FOREIGN KEY (`id_evento`) REFERENCES `evento_local`(`id_evento`)
                 ON DELETE CASCADE ON UPDATE CASCADE'
            );
        } catch (Throwable $e) {
            error_log('apply_evento_local_mapa_comentarios fk_elc_evento: ' . $e->getMessage());
        }
    }

    $msg = 'Mapa y comentarios de eventos listos';
    echo json_encode(['ok' => true, 'msg' => $msg], JSON_UNESCAPED_UNICODE);
    if (PHP_SAPI === 'cli') {
        echo PHP_EOL;
    }
} catch (Throwable $e) {
    error_log('apply_evento_local_mapa_comentarios: ' . $e->getMessage());
    if (PHP_SAPI !== 'cli') {
        http_response_code(500);
    }
    echo json_encode(['ok' => false, 'msg' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
    if (PHP_SAPI === 'cli') {
        echo PHP_EOL;
        exit(1);
    }
}
