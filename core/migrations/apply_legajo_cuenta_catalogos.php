<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';
require_once __DIR__ . '/../../includes/cuenta_menus_helper.php';

date_default_timezone_set('America/Lima');
$pdo->exec('SET NAMES utf8mb4');

$columnExists = static function (PDO $pdo, string $table, string $column): bool {
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.columns
         WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?'
    );
    $st->execute([$table, $column]);

    return (int) $st->fetchColumn() > 0;
};

$tableExists = static function (PDO $pdo, string $table): bool {
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.tables
         WHERE table_schema = DATABASE() AND table_name = ?'
    );
    $st->execute([$table]);

    return (int) $st->fetchColumn() > 0;
};

try {
    $columnas = [
        'dni' => "varchar(8) NOT NULL DEFAULT '' AFTER `apellido_materno`",
        'direccion' => "varchar(120) NOT NULL DEFAULT '' AFTER `dni`",
        'telefono' => "varchar(80) NOT NULL DEFAULT '' AFTER `direccion`",
        'correo' => "varchar(120) NOT NULL DEFAULT '' AFTER `telefono`",
    ];
    foreach ($columnas as $columna => $def) {
        if (!$columnExists($pdo, 'personal', $columna)) {
            $pdo->exec("ALTER TABLE `personal` ADD COLUMN `{$columna}` {$def}");
        }
    }

    $sqlFile = __DIR__ . '/2026_09_29_legajo_cuenta_catalogos.sql';
    if (!is_readable($sqlFile)) {
        throw new RuntimeException('No se encontró 2026_09_29_legajo_cuenta_catalogos.sql');
    }
    $pdo->exec((string) file_get_contents($sqlFile));

    if ($tableExists($pdo, 'menus_cuenta')) {
        $menus = [
            ['legajo_catalogos', 'Catálogos de legajo', 'fa-list'],
            ['legajo_personal', 'Personal', 'fa-id-badge'],
        ];
        $stMenu = $pdo->prepare('SELECT id_menu FROM menus_cuenta WHERE slug = ? LIMIT 1');
        $ins = $pdo->prepare(
            'INSERT INTO menus_cuenta (slug, nombre, icono, grupo, orden, estado, es_sistema)
             VALUES (?, ?, ?, ?, ?, ?, 1)'
        );
        $insRol = $pdo->prepare(
            'INSERT INTO menus_cuenta_rol (id_menu, rol, activo)
             VALUES (?, ?, 1)
             ON DUPLICATE KEY UPDATE activo = VALUES(activo)'
        );
        foreach ($menus as $menu) {
            $stMenu->execute([$menu[0]]);
            $idMenu = (int) $stMenu->fetchColumn();
            if ($idMenu <= 0) {
                $orden = (int) $pdo->query('SELECT COALESCE(MAX(orden), 0) + 1 FROM menus_cuenta')->fetchColumn();
                $ins->execute([$menu[0], $menu[1], $menu[2], 'principal', $orden, 'activo']);
                $idMenu = (int) $pdo->lastInsertId();
            }
            if ($idMenu > 0 && $tableExists($pdo, 'menus_cuenta_rol')) {
                foreach (cuenta_menus_roles($pdo) as $rol) {
                    $insRol->execute([$idMenu, $rol]);
                }
            }
        }
        if (function_exists('cuenta_menus_invalidar_cache')) {
            cuenta_menus_invalidar_cache($pdo);
        }
    }

    echo json_encode(['ok' => true, 'msg' => 'Catálogos de cuenta y personal listos'], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
    exit(1);
}
