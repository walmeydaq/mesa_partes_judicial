<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';

date_default_timezone_set('America/Lima');

function mc_table_exists(PDO $pdo, string $table): bool
{
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.tables
         WHERE table_schema = DATABASE() AND table_name = ?'
    );
    $st->execute([$table]);

    return (int) $st->fetchColumn() > 0;
}

function mc_menu_admin_exists(PDO $pdo, string $currentPage): bool
{
    $st = $pdo->prepare('SELECT COUNT(*) FROM menus_admin WHERE current_page = ?');
    $st->execute([$currentPage]);

    return (int) $st->fetchColumn() > 0;
}

/** @return array<string, array{nombre: string, icono: string, orden: int}> */
function mc_seed_menus(): array
{
    return [
        'mi_panel' => ['nombre' => 'Mi Panel', 'icono' => 'fa-border-all', 'orden' => 1],
        'mis_pedidos' => ['nombre' => 'Mis pedidos', 'icono' => 'fa-shopping-bag', 'orden' => 2],
        'mi_monedero' => ['nombre' => 'Mi monedero', 'icono' => 'fa-wallet', 'orden' => 3],
        'favoritos' => ['nombre' => 'Mis favoritos', 'icono' => 'fa-heart', 'orden' => 4],
        'me_encantan' => ['nombre' => 'Me encantan', 'icono' => 'fa-store', 'orden' => 5],
        'mis_sorteos' => ['nombre' => 'Mis sorteos', 'icono' => 'fa-ticket-alt', 'orden' => 6],
        'mis_celebraciones' => ['nombre' => 'Mis Celebraciones', 'icono' => 'fa-gift', 'orden' => 7],
        'mis_eventos' => ['nombre' => 'Mis Eventos', 'icono' => 'fa-calendar-alt', 'orden' => 8],
        'mis_publicaciones' => ['nombre' => 'Mis publicaciones', 'icono' => 'fa-newspaper', 'orden' => 9],
        'mis_empleos' => ['nombre' => 'Mis Empleos', 'icono' => 'fa-briefcase', 'orden' => 10],
        'mi_directorio' => ['nombre' => 'Mi Directorio', 'icono' => 'fa-store', 'orden' => 11],
        'mis_catalogos' => ['nombre' => 'Mis catálogos', 'icono' => 'fa-book-open', 'orden' => 12],
        'mi_guia' => ['nombre' => 'Mi guía turística', 'icono' => 'fa-map-location-dot', 'orden' => 13],
        'mis_comentarios' => ['nombre' => 'Mis comentarios', 'icono' => 'fa-comment-dots', 'orden' => 14],
        'comentarios_afiliados' => ['nombre' => 'Comentarios afiliados', 'icono' => 'fa-comments', 'orden' => 15],
        'mis_devoluciones' => ['nombre' => 'Mis devoluciones', 'icono' => 'fa-undo-alt', 'orden' => 16],
    ];
}

/** @return array<string, list<string>> */
function mc_defaults_por_rol(): array
{
    $usuario = [
        'mi_panel', 'mis_pedidos', 'mi_monedero', 'favoritos', 'me_encantan',
        'mis_sorteos', 'mis_celebraciones', 'mis_eventos', 'mis_comentarios', 'comentarios_afiliados', 'mis_devoluciones',
    ];
    $afiliado = array_merge($usuario, ['mis_publicaciones', 'mis_empleos', 'mi_directorio', 'mis_catalogos', 'mi_guia']);

    return [
        'usuario' => $usuario,
        'afiliado' => $afiliado,
        'admin' => $usuario,
        'asociado' => ['mi_panel'],
        'repartidor' => ['mi_panel'],
    ];
}

try {
    if (!mc_table_exists($pdo, 'menus_cuenta')) {
        $sqlFile = __DIR__ . '/2026_07_10_menus_cuenta.sql';
        if (!is_readable($sqlFile)) {
            throw new RuntimeException('No se encontró 2026_07_10_menus_cuenta.sql');
        }
        $pdo->exec((string) file_get_contents($sqlFile));
    } elseif (!mc_table_exists($pdo, 'menus_cuenta_rol')) {
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS `menus_cuenta_rol` (
              `id_menu` INT UNSIGNED NOT NULL,
              `rol` VARCHAR(32) NOT NULL,
              `activo` TINYINT(1) NOT NULL DEFAULT 1,
              PRIMARY KEY (`id_menu`, `rol`),
              CONSTRAINT `fk_menus_cuenta_rol_menu` FOREIGN KEY (`id_menu`) REFERENCES `menus_cuenta` (`id_menu`) ON DELETE CASCADE ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }

    $insMenu = $pdo->prepare(
        "INSERT INTO menus_cuenta (slug, nombre, icono, grupo, orden, estado, es_sistema)
         VALUES (?, ?, ?, 'principal', ?, 'activo', 1)
         ON DUPLICATE KEY UPDATE
           nombre = VALUES(nombre),
           icono = VALUES(icono),
           orden = VALUES(orden)"
    );

    $menuIds = [];
    foreach (mc_seed_menus() as $slug => $meta) {
        $insMenu->execute([$slug, $meta['nombre'], $meta['icono'], $meta['orden']]);
        $stId = $pdo->prepare('SELECT id_menu FROM menus_cuenta WHERE slug = ? LIMIT 1');
        $stId->execute([$slug]);
        $menuIds[$slug] = (int) $stId->fetchColumn();
    }

    $roles = ['usuario', 'afiliado', 'admin', 'asociado', 'repartidor'];
    $defaults = mc_defaults_por_rol();

    $insRol = $pdo->prepare(
        'INSERT INTO menus_cuenta_rol (id_menu, rol, activo)
         VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE activo = VALUES(activo)'
    );

    foreach ($menuIds as $slug => $idMenu) {
        foreach ($roles as $rol) {
            $activo = in_array($slug, $defaults[$rol] ?? [], true) ? 1 : 0;
            $stExists = $pdo->prepare(
                'SELECT COUNT(*) FROM menus_cuenta_rol WHERE id_menu = ? AND rol = ?'
            );
            $stExists->execute([$idMenu, $rol]);
            if ((int) $stExists->fetchColumn() === 0) {
                $insRol->execute([$idMenu, $rol, $activo]);
            }
        }
    }

    if (!mc_menu_admin_exists($pdo, 'menus_cuenta')) {
        $pdo->exec(
            "INSERT INTO `menus_admin` (`nombre`, `url`, `current_page`, `icono`, `orden`, `estado`) VALUES
            ('Menús de cuenta', '/admin/menus_cuenta', 'menus_cuenta', 'fas fa-user-circle', 96, 'activo')"
        );
    } else {
        $pdo->exec(
            "UPDATE `menus_admin` SET
                `nombre` = 'Menús de cuenta',
                `url` = '/admin/menus_cuenta',
                `icono` = 'fas fa-user-circle',
                `orden` = 96,
                `estado` = 'activo'
             WHERE `current_page` = 'menus_cuenta'"
        );
    }

    $pdo->exec(
        "INSERT IGNORE INTO `usuario_menus_admin` (`id_usuario`, `id_menu`, `puede_ver`, `puede_editar`)
         SELECT u.id_usuario, m.id_menu, 1, 1
           FROM `usuario` u
           JOIN `menus_admin` m ON m.current_page = 'menus_cuenta' AND m.estado = 'activo'
          WHERE u.rol = 'admin' AND u.estado = 'activo'"
    );

    echo json_encode(['ok' => true, 'msg' => 'Menús de cuenta configurados'], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
