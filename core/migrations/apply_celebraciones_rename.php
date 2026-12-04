<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';

function celebracion_rename_table_exists(PDO $pdo, string $table): bool
{
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?'
    );
    $st->execute([$table]);
    return (int) $st->fetchColumn() > 0;
}

function celebracion_rename_column_exists(PDO $pdo, string $table, string $column): bool
{
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
    );
    $st->execute([$table, $column]);
    return (int) $st->fetchColumn() > 0;
}

try {
    if (celebracion_rename_table_exists($pdo, 'evento_principal') && !celebracion_rename_table_exists($pdo, 'celebracion')) {
        $pdo->exec('RENAME TABLE `evento_principal` TO `celebracion`');
    }
    if (celebracion_rename_table_exists($pdo, 'evento_tipo') && !celebracion_rename_table_exists($pdo, 'celebracion_tipo')) {
        $pdo->exec('RENAME TABLE `evento_tipo` TO `celebracion_tipo`');
    }
    if (celebracion_rename_table_exists($pdo, 'evento_lista_regalos') && !celebracion_rename_table_exists($pdo, 'celebracion_lista_regalos')) {
        $pdo->exec('RENAME TABLE `evento_lista_regalos` TO `celebracion_lista_regalos`');
    }
    if (celebracion_rename_table_exists($pdo, 'evento_reserva') && !celebracion_rename_table_exists($pdo, 'celebracion_reserva')) {
        $pdo->exec('RENAME TABLE `evento_reserva` TO `celebracion_reserva`');
    }
    if (celebracion_rename_table_exists($pdo, 'evento_invitados') && !celebracion_rename_table_exists($pdo, 'celebracion_invitado')) {
        $pdo->exec('RENAME TABLE `evento_invitados` TO `celebracion_invitado`');
    }

    if (celebracion_rename_table_exists($pdo, 'celebracion')
        && celebracion_rename_column_exists($pdo, 'celebracion', 'id_evento')
        && !celebracion_rename_column_exists($pdo, 'celebracion', 'id_celebracion')) {
        $pdo->exec('ALTER TABLE `celebracion` CHANGE COLUMN `id_evento` `id_celebracion` INT(11) NOT NULL AUTO_INCREMENT');
    }
    if (celebracion_rename_table_exists($pdo, 'celebracion_lista_regalos')
        && celebracion_rename_column_exists($pdo, 'celebracion_lista_regalos', 'id_evento')
        && !celebracion_rename_column_exists($pdo, 'celebracion_lista_regalos', 'id_celebracion')) {
        $pdo->exec('ALTER TABLE `celebracion_lista_regalos` CHANGE COLUMN `id_evento` `id_celebracion` INT(11) NOT NULL');
    }
    if (celebracion_rename_table_exists($pdo, 'celebracion_reserva')
        && celebracion_rename_column_exists($pdo, 'celebracion_reserva', 'id_evento')
        && !celebracion_rename_column_exists($pdo, 'celebracion_reserva', 'id_celebracion')) {
        $pdo->exec('ALTER TABLE `celebracion_reserva` CHANGE COLUMN `id_evento` `id_celebracion` INT(11) NOT NULL');
    }
    if (celebracion_rename_table_exists($pdo, 'celebracion_invitado')
        && celebracion_rename_column_exists($pdo, 'celebracion_invitado', 'id_evento')
        && !celebracion_rename_column_exists($pdo, 'celebracion_invitado', 'id_celebracion')) {
        $pdo->exec('ALTER TABLE `celebracion_invitado` CHANGE COLUMN `id_evento` `id_celebracion` INT(11) NOT NULL');
    }

    $pdo->exec(
        "UPDATE `menus_admin`
         SET `nombre` = 'Celebraciones',
             `current_page` = 'celebraciones',
             `url` = '../celebraciones/celebraciones.php'
         WHERE `current_page` = 'eventos'
            OR `url` LIKE '%modules/eventos/eventos.php%'
            OR `url` LIKE '%/eventos/eventos.php%'"
    );

    echo json_encode(['ok' => true, 'msg' => 'Tablas y menú de celebraciones actualizados'], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('apply_celebraciones_rename: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
