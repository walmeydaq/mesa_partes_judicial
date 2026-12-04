<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';

date_default_timezone_set('America/Lima');

function cat_migration_table_exists(PDO $pdo, string $table): bool
{
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?'
    );
    $st->execute([$table]);
    return (int) $st->fetchColumn() > 0;
}

function cat_migration_column_exists(PDO $pdo, string $table, string $column): bool
{
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
    );
    $st->execute([$table, $column]);
    return (int) $st->fetchColumn() > 0;
}

try {
    if (!cat_migration_table_exists($pdo, 'directorio_afiliado_catalogo_config')) {
        $pdo->exec(
            "CREATE TABLE `directorio_afiliado_catalogo_config` (
              `id_afiliado` BIGINT(20) UNSIGNED NOT NULL,
              `catalogo_activo` TINYINT(1) NOT NULL DEFAULT 0,
              `fondo_tipo` ENUM('predeterminado','personalizado') NOT NULL DEFAULT 'predeterminado',
              `fondo_preset` VARCHAR(50) DEFAULT NULL,
              `fondo_personalizado` VARCHAR(255) DEFAULT NULL,
              `titulo_catalogo` VARCHAR(150) DEFAULT NULL,
              `fecha_actualizacion` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
              PRIMARY KEY (`id_afiliado`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"
        );
    }

    if (!cat_migration_table_exists($pdo, 'directorio_afiliado_catalogo_categoria')) {
        $pdo->exec(
            "CREATE TABLE `directorio_afiliado_catalogo_categoria` (
              `id_categoria` INT(11) NOT NULL AUTO_INCREMENT,
              `id_afiliado` INT(11) NOT NULL,
              `nombre` VARCHAR(120) NOT NULL,
              `slug` VARCHAR(120) NOT NULL,
              `orden` INT(11) NOT NULL DEFAULT 0,
              `estado` ENUM('activo','inactivo') NOT NULL DEFAULT 'activo',
              PRIMARY KEY (`id_categoria`),
              UNIQUE KEY `uk_cat_af_slug` (`id_afiliado`,`slug`),
              KEY `idx_cat_afiliado` (`id_afiliado`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"
        );
    }

    if (!cat_migration_table_exists($pdo, 'directorio_afiliado_catalogo_item')) {
        $pdo->exec(
            "CREATE TABLE `directorio_afiliado_catalogo_item` (
              `id_item` INT(11) NOT NULL AUTO_INCREMENT,
              `id_afiliado` INT(11) NOT NULL,
              `id_categoria` INT(11) DEFAULT NULL,
              `tipo` ENUM('producto','servicio') NOT NULL DEFAULT 'producto',
              `nombre` VARCHAR(200) NOT NULL,
              `slug` VARCHAR(200) NOT NULL,
              `descripcion` TEXT DEFAULT NULL,
              `precio` DECIMAL(10,2) DEFAULT NULL,
              `url_imagen` VARCHAR(255) DEFAULT NULL,
              `orden` INT(11) NOT NULL DEFAULT 0,
              `estado` ENUM('activo','inactivo') NOT NULL DEFAULT 'activo',
              `fecha_registro` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id_item`),
              UNIQUE KEY `uk_item_af_slug` (`id_afiliado`,`slug`),
              KEY `idx_item_afiliado` (`id_afiliado`),
              KEY `idx_item_categoria` (`id_categoria`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"
        );
    }

    if (!cat_migration_table_exists($pdo, 'directorio_afiliado_catalogo_atributo')) {
        $pdo->exec(
            "CREATE TABLE `directorio_afiliado_catalogo_atributo` (
              `id_atributo` INT(11) NOT NULL AUTO_INCREMENT,
              `id_item` INT(11) NOT NULL,
              `titulo` VARCHAR(120) NOT NULL,
              `valor` VARCHAR(255) NOT NULL,
              `orden` INT(11) NOT NULL DEFAULT 0,
              PRIMARY KEY (`id_atributo`),
              KEY `idx_attr_item` (`id_item`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"
        );
    }

    if (!cat_migration_table_exists($pdo, 'directorio_afiliado_catalogo_imagen')) {
        $pdo->exec(
            "CREATE TABLE `directorio_afiliado_catalogo_imagen` (
              `id_imagen` INT(11) NOT NULL AUTO_INCREMENT,
              `id_item` INT(11) NOT NULL,
              `url_imagen` VARCHAR(255) NOT NULL,
              `orden` INT(11) NOT NULL DEFAULT 0,
              PRIMARY KEY (`id_imagen`),
              KEY `idx_img_item` (`id_item`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"
        );
    }

    $pdo->exec(
        "UPDATE `directorio_plan`
         SET `caracteristicas_json` = JSON_SET(
             COALESCE(NULLIF(`caracteristicas_json`, ''), '{}'),
             '$.catalogo',
             false
         )
         WHERE `slug` = 'gratuito'"
    );

    $pdo->exec(
        "UPDATE `directorio_plan`
         SET `caracteristicas_json` = JSON_SET(
             COALESCE(NULLIF(`caracteristicas_json`, ''), '{}'),
             '$.catalogo',
             true
         )
         WHERE `slug` <> 'gratuito'"
    );

    $st = $pdo->prepare('SELECT COUNT(*) FROM menus_admin WHERE current_page = ?');
    $st->execute(['catalogo_afiliados']);
    if ((int) $st->fetchColumn() === 0) {
        $pdo->exec(
            "INSERT INTO `menus_admin` (`nombre`, `url`, `current_page`, `icono`, `orden`, `estado`) VALUES
            ('Catálogo Afiliados', '/admin/catalogo_afiliados', 'catalogo_afiliados', 'fas fa-book-open', 27, 'activo')"
        );
    } else {
        $pdo->exec(
            "UPDATE `menus_admin` SET `url` = '/admin/catalogo_afiliados'
             WHERE `current_page` = 'catalogo_afiliados'"
        );
    }

    $pdo->exec(
        "INSERT IGNORE INTO `usuario_menus_admin` (`id_usuario`, `id_menu`, `puede_ver`, `puede_editar`)
         SELECT u.id_usuario, m.id_menu, 1, 1
           FROM `usuario` u
           JOIN `menus_admin` m ON m.current_page = 'catalogo_afiliados' AND m.estado = 'activo'
          WHERE u.rol = 'admin' AND u.estado = 'activo'"
    );

    if (!cat_migration_column_exists($pdo, 'directorio_afiliado_catalogo_config', 'pedido_activo')) {
        $pdo->exec(
            "ALTER TABLE `directorio_afiliado_catalogo_config`
             ADD COLUMN `pedido_activo` TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Permite pedidos por WhatsApp'
             AFTER `catalogo_activo`"
        );
    }

    if (!cat_migration_column_exists($pdo, 'directorio_afiliado_catalogo_config', 'vista_categorias')) {
        $pdo->exec(
            "ALTER TABLE `directorio_afiliado_catalogo_config`
             ADD COLUMN `vista_categorias` ENUM('combo','acordeon') NOT NULL DEFAULT 'combo'
             COMMENT 'Modo de navegación por categorías'
             AFTER `pedido_activo`"
        );
    }

    if (!cat_migration_column_exists($pdo, 'directorio_afiliado_catalogo_config', 'visitas')) {
        $pdo->exec(
            "ALTER TABLE `directorio_afiliado_catalogo_config`
             ADD COLUMN `visitas` INT(10) UNSIGNED NOT NULL DEFAULT 0
             AFTER `vista_categorias`"
        );
    }

    if (!cat_migration_table_exists($pdo, 'directorio_afiliado_catalogo_visita_historial')) {
        $pdo->exec(
            "CREATE TABLE `directorio_afiliado_catalogo_visita_historial` (
              `id_historial` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
              `id_afiliado` BIGINT(20) UNSIGNED NOT NULL,
              `id_usuario` BIGINT(20) UNSIGNED DEFAULT NULL,
              `ip` VARCHAR(45) NOT NULL,
              `fecha_visita` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id_historial`),
              KEY `idx_acvh_usuario_fecha` (`id_usuario`, `fecha_visita`),
              KEY `idx_acvh_afiliado` (`id_afiliado`),
              KEY `idx_acvh_fecha` (`fecha_visita`),
              KEY `idx_acvh_usuario_afiliado_fecha` (`id_usuario`, `id_afiliado`, `fecha_visita`),
              KEY `idx_acvh_ip_afiliado_fecha` (`ip`, `id_afiliado`, `fecha_visita`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"
        );
    }

    echo json_encode(['ok' => true, 'msg' => 'Catálogo afiliado configurado'], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
