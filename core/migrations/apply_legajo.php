<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';
require_once __DIR__ . '/../../includes/cuenta_menus_helper.php';

date_default_timezone_set('America/Lima');
$pdo->exec('SET NAMES utf8mb4');

$tableExists = static function (PDO $pdo, string $table): bool {
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.tables
         WHERE table_schema = DATABASE() AND table_name = ?'
    );
    $st->execute([$table]);

    return (int) $st->fetchColumn() > 0;
};

try {
    $sqlFile = __DIR__ . '/2026_09_29_legajo.sql';
    if (!is_readable($sqlFile)) {
        throw new RuntimeException('No se encontró 2026_09_29_legajo.sql');
    }
    $pdo->exec((string) file_get_contents($sqlFile));

    if ($tableExists($pdo, 'menus_cuenta')) {
        $stMenu = $pdo->prepare('SELECT id_menu FROM menus_cuenta WHERE slug = ? LIMIT 1');
        $stMenu->execute(['legajos']);
        $idMenu = (int) $stMenu->fetchColumn();
        if ($idMenu <= 0) {
            $orden = (int) $pdo->query('SELECT COALESCE(MAX(orden), 0) + 1 FROM menus_cuenta')->fetchColumn();
            $ins = $pdo->prepare(
                'INSERT INTO menus_cuenta (slug, nombre, icono, grupo, orden, estado, es_sistema)
                 VALUES (?, ?, ?, ?, ?, ?, 1)'
            );
            $ins->execute(['legajos', 'Legajos', 'fa-folder-open', 'principal', $orden, 'activo']);
            $idMenu = (int) $pdo->lastInsertId();
        }
        if ($idMenu > 0 && $tableExists($pdo, 'menus_cuenta_rol')) {
            $insRol = $pdo->prepare(
                'INSERT INTO menus_cuenta_rol (id_menu, rol, activo)
                 VALUES (?, ?, 1)
                 ON DUPLICATE KEY UPDATE activo = VALUES(activo)'
            );
            foreach (cuenta_menus_roles($pdo) as $rol) {
                $insRol->execute([$idMenu, $rol]);
            }
        }
        if (function_exists('cuenta_menus_invalidar_cache')) {
            cuenta_menus_invalidar_cache($pdo);
        }
    }

    if ($tableExists($pdo, 'menus_admin')) {
        $menusAdmin = [
            ['Legajos', '../legajos/legajos.php', 'legajos', 'fas fa-folder-open'],
            ['Catálogos de legajo', '../legajo_catalogos/legajo_catalogos.php', 'legajo_catalogos', 'fas fa-list'],
        ];
        $ordenBase = (int) $pdo->query('SELECT COALESCE(MAX(orden), 0) FROM menus_admin')->fetchColumn();
        $insAdmin = $pdo->prepare(
            'INSERT INTO menus_admin (nombre, url, current_page, icono, orden, estado)
             SELECT ?, ?, ?, ?, ?, ?
             FROM DUAL
             WHERE NOT EXISTS (SELECT 1 FROM menus_admin WHERE current_page = ?)'
        );
        foreach ($menusAdmin as $i => $menu) {
            $ordenBase++;
            $insAdmin->execute([$menu[0], $menu[1], $menu[2], $menu[3], $ordenBase, 'activo', $menu[2]]);
        }
        if ($tableExists($pdo, 'usuario_menus_admin')) {
            $insPerm = $pdo->prepare(
                'INSERT IGNORE INTO usuario_menus_admin (id_usuario, id_menu, puede_ver, puede_editar)
                 SELECT u.id_usuario, m.id_menu, 1, 1
                 FROM usuario u
                 JOIN menus_admin m ON m.current_page = ? AND m.estado = ?
                 WHERE u.rol = ? AND u.estado = ?'
            );
            $insPerm->execute(['legajos', 'activo', 'admin', 'activo']);
            $insPerm->execute(['legajo_catalogos', 'activo', 'admin', 'activo']);
        }
    }

    echo json_encode([
        'ok' => true,
        'msg' => 'Módulo de legajos aplicado',
        'tabla_legajo' => $tableExists($pdo, 'legajo'),
        'tabla_expediente' => $tableExists($pdo, 'legajo_expediente'),
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
