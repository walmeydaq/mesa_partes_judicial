<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';

date_default_timezone_set('America/Lima');

$pdo->exec('SET NAMES utf8mb4');

function comu_table_exists(PDO $pdo, string $table): bool
{
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.tables
         WHERE table_schema = DATABASE() AND table_name = ?'
    );
    $st->execute([$table]);

    return (int) $st->fetchColumn() > 0;
}

function comu_column_exists(PDO $pdo, string $table, string $column): bool
{
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
    );
    $st->execute([$table, $column]);

    return (int) $st->fetchColumn() > 0;
}

$comuBeneficiosDefault = "Publica en el muro de la comunidad y en el directorio.\n"
    . "Participa automáticamente en todos los sorteos: recibes un ticket por cada sorteo nuevo.\n"
    . "Insignia de miembro de la comunidad en tus publicaciones.\n"
    . "Apoya el crecimiento del directorio local de Chincha.";

try {
    // 1. Tablas de membresía y pagos.
    if (!comu_table_exists($pdo, 'comunidad_membresia')) {
        $pdo->exec(
            "CREATE TABLE `comunidad_membresia` (
              `id_membresia` INT UNSIGNED NOT NULL AUTO_INCREMENT,
              `id_usuario` BIGINT(20) UNSIGNED NOT NULL,
              `estado` ENUM('activo','vencido','cancelado') NOT NULL DEFAULT 'activo',
              `fecha_inicio` DATE DEFAULT NULL,
              `fecha_fin` DATE DEFAULT NULL,
              `fecha_registro` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
              `fecha_actualizacion` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
              PRIMARY KEY (`id_membresia`),
              UNIQUE KEY `uk_comunidad_membresia_usuario` (`id_usuario`),
              KEY `idx_comunidad_membresia_estado` (`estado`, `fecha_fin`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }

    if (!comu_table_exists($pdo, 'comunidad_pago')) {
        $pdo->exec(
            "CREATE TABLE `comunidad_pago` (
              `id_pago` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
              `id_usuario` BIGINT(20) UNSIGNED NOT NULL,
              `monto` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
              `pago_metodo` ENUM('yape','plin') NOT NULL,
              `pago_estado` ENUM('en_revision','pagado','rechazado') NOT NULL DEFAULT 'en_revision',
              `pago_referencia` VARCHAR(120) DEFAULT NULL,
              `voucher_url` VARCHAR(255) DEFAULT NULL,
              `motivo_rechazo` VARCHAR(255) DEFAULT NULL,
              `id_admin_aprobador` BIGINT(20) UNSIGNED DEFAULT NULL,
              `fecha_solicitud` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
              `fecha_aprobacion` DATETIME DEFAULT NULL,
              PRIMARY KEY (`id_pago`),
              KEY `idx_comunidad_pago_usuario` (`id_usuario`),
              KEY `idx_comunidad_pago_estado` (`pago_estado`, `fecha_solicitud`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }

    // 2. Configuración: precio anual + beneficios (tabla única `configuracion`).
    if (comu_table_exists($pdo, 'configuracion')) {
        if (!comu_column_exists($pdo, 'configuracion', 'comunidad_precio_anual')) {
            $pdo->exec("ALTER TABLE `configuracion` ADD COLUMN `comunidad_precio_anual` DECIMAL(10,2) NOT NULL DEFAULT 0.00");
        }
        if (!comu_column_exists($pdo, 'configuracion', 'comunidad_beneficios')) {
            $pdo->exec("ALTER TABLE `configuracion` ADD COLUMN `comunidad_beneficios` TEXT DEFAULT NULL");
        }
        // Semilla de beneficios si está vacío (fila única de configuración).
        $pdo->prepare(
            "UPDATE `configuracion`
             SET `comunidad_beneficios` = ?
             WHERE `comunidad_beneficios` IS NULL OR `comunidad_beneficios` = ''"
        )->execute([$comuBeneficiosDefault]);
        // Precio anual por defecto si aún es 0.
        $pdo->exec("UPDATE `configuracion` SET `comunidad_precio_anual` = 30.00 WHERE `comunidad_precio_anual` <= 0");
    }

    // 3. Menú admin.
    $stMenuAdmin = $pdo->prepare('SELECT COUNT(*) FROM menus_admin WHERE current_page = ?');
    $stMenuAdmin->execute(['comunidad']);
    if ((int) $stMenuAdmin->fetchColumn() === 0) {
        $pdo->exec(
            "INSERT INTO `menus_admin` (`nombre`, `url`, `current_page`, `icono`, `orden`, `estado`)
             VALUES ('Comunidad', '../comunidad/comunidad.php', 'comunidad', 'fas fa-users', 41, 'activo')"
        );
    }

    // Permiso a administradores.
    $pdo->exec(
        "INSERT IGNORE INTO `usuario_menus_admin` (`id_usuario`, `id_menu`, `puede_ver`, `puede_editar`)
         SELECT u.id_usuario, m.id_menu, 1, 1
           FROM `usuario` u
           JOIN `menus_admin` m ON m.current_page = 'comunidad' AND m.estado = 'activo'
          WHERE u.rol = 'admin' AND u.estado = 'activo'"
    );

    // 4. Menú del panel de cuenta (solo rol usuario) + publicaciones para usuario.
    if (comu_table_exists($pdo, 'menus_cuenta') && comu_table_exists($pdo, 'menus_cuenta_rol')) {
        $pdo->prepare(
            "INSERT INTO menus_cuenta (slug, nombre, icono, grupo, orden, estado, es_sistema)
             VALUES ('comunidad', 'Comunidad', 'fa-users', 'principal', 6, 'activo', 1)
             ON DUPLICATE KEY UPDATE nombre = VALUES(nombre), icono = VALUES(icono)"
        )->execute();

        $stId = $pdo->prepare('SELECT id_menu FROM menus_cuenta WHERE slug = ? LIMIT 1');
        $stId->execute(['comunidad']);
        $idMenuComunidad = (int) $stId->fetchColumn();

        $stId->execute(['mis_publicaciones']);
        $idMenuPublicaciones = (int) $stId->fetchColumn();

        $insRol = $pdo->prepare(
            'INSERT INTO menus_cuenta_rol (id_menu, rol, activo)
             VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE activo = VALUES(activo)'
        );

        // Comunidad: activa solo para "usuario"; inactiva para el resto de roles.
        if ($idMenuComunidad > 0) {
            foreach (['usuario', 'afiliado', 'admin', 'asociado', 'repartidor'] as $rol) {
                $insRol->execute([$idMenuComunidad, $rol, $rol === 'usuario' ? 1 : 0]);
            }
        }

        // Publicaciones: habilitar para el rol "usuario" (miembros de la comunidad).
        if ($idMenuPublicaciones > 0) {
            $insRol->execute([$idMenuPublicaciones, 'usuario', 1]);
        }
    }

    // 5. Invalidar caché de menús de cuenta.
    require_once __DIR__ . '/../../includes/cuenta_menus_helper.php';
    cuenta_menus_invalidar_cache($pdo);

    echo json_encode(['ok' => true, 'msg' => 'Módulo Comunidad configurado'], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
