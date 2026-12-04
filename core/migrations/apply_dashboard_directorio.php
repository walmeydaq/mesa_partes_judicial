<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';

date_default_timezone_set('America/Lima');

function dd_migration_table_exists(PDO $pdo, string $table): bool
{
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?'
    );
    $st->execute([$table]);
    return (int) $st->fetchColumn() > 0;
}

function dd_migration_fk_exists(PDO $pdo, string $table, string $constraint): bool
{
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.table_constraints
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND CONSTRAINT_NAME = ? AND CONSTRAINT_TYPE = ?'
    );
    $st->execute([$table, $constraint, 'FOREIGN KEY']);
    return (int) $st->fetchColumn() > 0;
}

function dd_migration_menu_exists(PDO $pdo, string $currentPage): bool
{
    $st = $pdo->prepare('SELECT COUNT(*) FROM menus_admin WHERE current_page = ?');
    $st->execute([$currentPage]);
    return (int) $st->fetchColumn() > 0;
}

try {
    if (!dd_migration_table_exists($pdo, 'directorio_busqueda_log')) {
        $pdo->exec(
            "CREATE TABLE `directorio_busqueda_log` (
              `id_busqueda` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
              `termino` VARCHAR(255) NOT NULL,
              `resultados` INT(11) NOT NULL DEFAULT 0,
              `id_usuario` BIGINT(20) UNSIGNED DEFAULT NULL,
              `ip` VARCHAR(45) NOT NULL,
              `id_rubro` INT(11) DEFAULT NULL,
              `id_distrito` INT(11) DEFAULT NULL,
              `origen` ENUM('listado','autocomplete') NOT NULL DEFAULT 'listado',
              `fecha_busqueda` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id_busqueda`),
              KEY `idx_dbl_fecha` (`fecha_busqueda`),
              KEY `idx_dbl_termino` (`termino`),
              KEY `idx_dbl_usuario` (`id_usuario`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"
        );
    }

    if (!dd_migration_fk_exists($pdo, 'directorio_busqueda_log', 'fk_dbl_usuario')) {
        $pdo->exec(
            'ALTER TABLE `directorio_busqueda_log`
             ADD CONSTRAINT `fk_dbl_usuario` FOREIGN KEY (`id_usuario`)
             REFERENCES `usuario`(`id_usuario`) ON DELETE SET NULL ON UPDATE CASCADE'
        );
    }

    if (!dd_migration_menu_exists($pdo, 'dashboard_directorio')) {
        $pdo->exec(
            "INSERT INTO `menus_admin` (`nombre`, `url`, `current_page`, `icono`, `orden`, `estado`) VALUES
            ('Dashboard Directorio', '../dashboard_directorio/dashboard_directorio.php', 'dashboard_directorio', 'fas fa-chart-line', 26, 'activo')"
        );
    } else {
        $pdo->exec(
            "UPDATE `menus_admin` SET
                `nombre` = 'Dashboard Directorio',
                `url` = '../dashboard_directorio/dashboard_directorio.php',
                `icono` = 'fas fa-chart-line',
                `orden` = 26,
                `estado` = 'activo'
             WHERE `current_page` = 'dashboard_directorio'"
        );
    }

    $pdo->exec(
        "INSERT IGNORE INTO `usuario_menus_admin` (`id_usuario`, `id_menu`, `puede_ver`, `puede_editar`)
         SELECT u.id_usuario, m.id_menu, 1, 1
           FROM `usuario` u
           JOIN `menus_admin` m ON m.current_page = 'dashboard_directorio' AND m.estado = 'activo'
          WHERE u.rol = 'admin' AND u.estado = 'activo'"
    );

    echo json_encode(['ok' => true, 'msg' => 'Dashboard Directorio configurado'], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
