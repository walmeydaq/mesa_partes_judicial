<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';

header('Content-Type: application/json; charset=utf-8');

function evento_local_fecha_banner_column_exists(PDO $pdo, string $table, string $column): bool
{
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
    );
    $st->execute([$table, $column]);
    return (int) $st->fetchColumn() > 0;
}

try {
    $pdo->exec('SET NAMES utf8mb4');

    $stTable = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.tables
         WHERE table_schema = DATABASE() AND table_name = ?'
    );

    foreach (['evento_local', 'evento_local_solicitud'] as $table) {
        $stTable->execute([$table]);
        if ((int) $stTable->fetchColumn() === 0) {
            throw new RuntimeException('No existe la tabla ' . $table);
        }
    }

    if (!evento_local_fecha_banner_column_exists($pdo, 'evento_local', 'fecha_evento')) {
        $pdo->exec(
            'ALTER TABLE `evento_local`
             ADD COLUMN `fecha_evento` DATETIME DEFAULT NULL AFTER `fecha_fin`'
        );
    }
    if (!evento_local_fecha_banner_column_exists($pdo, 'evento_local', 'url_banner_publicidad')) {
        $after = evento_local_fecha_banner_column_exists($pdo, 'evento_local', 'url_imagen') ? 'url_imagen' : 'lugar';
        $pdo->exec(
            'ALTER TABLE `evento_local`
             ADD COLUMN `url_banner_publicidad` VARCHAR(255) DEFAULT NULL AFTER `' . $after . '`'
        );
    }
    if (!evento_local_fecha_banner_column_exists($pdo, 'evento_local', 'mostrar_publicador')) {
        $after = evento_local_fecha_banner_column_exists($pdo, 'evento_local', 'id_usuario') ? 'id_usuario' : 'organizador';
        $pdo->exec(
            'ALTER TABLE `evento_local`
             ADD COLUMN `mostrar_publicador` TINYINT(1) NOT NULL DEFAULT 0 AFTER `' . $after . '`'
        );
    }

    if (!evento_local_fecha_banner_column_exists($pdo, 'evento_local_solicitud', 'fecha_evento')) {
        $pdo->exec(
            'ALTER TABLE `evento_local_solicitud`
             ADD COLUMN `fecha_evento` DATETIME DEFAULT NULL AFTER `fecha_fin`'
        );
    }
    if (!evento_local_fecha_banner_column_exists($pdo, 'evento_local_solicitud', 'url_banner_publicidad')) {
        $after = evento_local_fecha_banner_column_exists($pdo, 'evento_local_solicitud', 'url_imagen') ? 'url_imagen' : 'lugar';
        $pdo->exec(
            'ALTER TABLE `evento_local_solicitud`
             ADD COLUMN `url_banner_publicidad` VARCHAR(255) DEFAULT NULL AFTER `' . $after . '`'
        );
    }
    if (!evento_local_fecha_banner_column_exists($pdo, 'evento_local_solicitud', 'mostrar_publicador')) {
        $after = evento_local_fecha_banner_column_exists($pdo, 'evento_local_solicitud', 'id_usuario') ? 'id_usuario' : 'organizador';
        $pdo->exec(
            'ALTER TABLE `evento_local_solicitud`
             ADD COLUMN `mostrar_publicador` TINYINT(1) NOT NULL DEFAULT 0 AFTER `' . $after . '`'
        );
    }

    $pdo->exec(
        'UPDATE `evento_local`
         SET `fecha_evento` = `fecha_inicio`
         WHERE `fecha_evento` IS NULL AND `fecha_inicio` IS NOT NULL'
    );
    $pdo->exec(
        'UPDATE `evento_local_solicitud`
         SET `fecha_evento` = `fecha_inicio`
         WHERE `fecha_evento` IS NULL AND `fecha_inicio` IS NOT NULL'
    );

    $stLegacy = $pdo->query(
        'SELECT COUNT(*) FROM `evento_local`
         WHERE `fecha_evento` IS NOT NULL AND `fecha_evento` <> `fecha_inicio`'
    );
    if ((int) $stLegacy->fetchColumn() === 0) {
        $pdo->exec(
            'UPDATE `evento_local`
             SET `fecha_inicio` = `fecha_registro`
             WHERE `fecha_registro` IS NOT NULL AND `fecha_inicio` > `fecha_registro`'
        );
        $pdo->exec(
            'UPDATE `evento_local`
             SET `fecha_fin` = NULL
             WHERE `fecha_fin` IS NOT NULL AND `fecha_fin` < NOW()'
        );
    }

    echo json_encode(['ok' => true, 'msg' => 'Eventos: fecha_evento, banner publicidad y publicador listos'], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
