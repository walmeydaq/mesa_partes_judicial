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
    $sqlFile = __DIR__ . '/2026_09_29_documento.sql';
    if (!is_readable($sqlFile)) {
        throw new RuntimeException('No se encontró 2026_09_29_documento.sql');
    }
    $pdo->exec((string) file_get_contents($sqlFile));

    if ($tableExists($pdo, 'menus_cuenta')) {
        $ins = $pdo->prepare(
            'INSERT INTO menus_cuenta (slug, nombre, icono, grupo, orden, estado, es_sistema)
             SELECT ?, ?, ?, ?, ?, ?, 1
             FROM DUAL
             WHERE NOT EXISTS (SELECT 1 FROM menus_cuenta WHERE slug = ?)'
        );
        $insRol = $pdo->prepare(
            'INSERT INTO menus_cuenta_rol (id_menu, rol, activo)
             VALUES (?, ?, 1)
             ON DUPLICATE KEY UPDATE activo = VALUES(activo)'
        );
        $stMenu = $pdo->prepare('SELECT id_menu FROM menus_cuenta WHERE slug = ? LIMIT 1');
        $menus = [
            ['documentos', 'Documentos', 'fa-file-lines'],
            ['bandeja_documentos', 'Bandeja de documentos', 'fa-inbox'],
            ['consulta_legajos', 'Consulta de legajos', 'fa-magnifying-glass'],
        ];
        foreach ($menus as $menu) {
            $orden = (int) $pdo->query('SELECT COALESCE(MAX(orden), 0) + 1 FROM menus_cuenta')->fetchColumn();
            $ins->execute([$menu[0], $menu[1], $menu[2], 'principal', $orden, 'activo', $menu[0]]);
            $stMenu->execute([$menu[0]]);
            $idMenu = (int) $stMenu->fetchColumn();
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

    echo json_encode(['ok' => true, 'msg' => 'Documentos, bandeja y consulta listos'], JSON_UNESCAPED_UNICODE), PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . PHP_EOL);
    exit(1);
}
