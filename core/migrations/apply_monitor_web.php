<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';

date_default_timezone_set('America/Lima');

function mw_migration_menu_exists(PDO $pdo, string $currentPage): bool
{
    $st = $pdo->prepare('SELECT COUNT(*) FROM menus_admin WHERE current_page = ?');
    $st->execute([$currentPage]);
    return (int) $st->fetchColumn() > 0;
}

try {
    if (!mw_migration_menu_exists($pdo, 'monitor_web')) {
        $pdo->exec(
            "INSERT INTO `menus_admin` (`nombre`, `url`, `current_page`, `icono`, `orden`, `estado`) VALUES
            ('Monitor Web', '/admin/monitor_web', 'monitor_web', 'fas fa-gauge-high', 95, 'activo')"
        );
    } else {
        $pdo->exec(
            "UPDATE `menus_admin` SET
                `nombre` = 'Monitor Web',
                `url` = '/admin/monitor_web',
                `icono` = 'fas fa-gauge-high',
                `orden` = 95,
                `estado` = 'activo'
             WHERE `current_page` = 'monitor_web'"
        );
    }

    $pdo->exec(
        "INSERT IGNORE INTO `usuario_menus_admin` (`id_usuario`, `id_menu`, `puede_ver`, `puede_editar`)
         SELECT u.id_usuario, m.id_menu, 1, 1
           FROM `usuario` u
           JOIN `menus_admin` m ON m.current_page = 'monitor_web' AND m.estado = 'activo'
          WHERE u.rol = 'admin' AND u.estado = 'activo'"
    );

    echo json_encode(['ok' => true, 'msg' => 'Monitor Web configurado'], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
