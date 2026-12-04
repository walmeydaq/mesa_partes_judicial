<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';
require_once __DIR__ . '/../../includes/cuenta_menus_helper.php';

date_default_timezone_set('America/Lima');

function ac_menu_id(PDO $pdo, string $slug): int
{
    $st = $pdo->prepare('SELECT id_menu FROM menus_cuenta WHERE slug = ? LIMIT 1');
    $st->execute([$slug]);
    return (int) $st->fetchColumn();
}

/** @return list<string> */
function ac_menu_roles(): array
{
    return ['usuario', 'afiliado', 'admin', 'asociado'];
}

try {
    $tableExists = static function (PDO $pdo, string $table): bool {
        $st = $pdo->prepare(
            'SELECT COUNT(*) FROM information_schema.tables
             WHERE table_schema = DATABASE() AND table_name = ?'
        );
        $st->execute([$table]);
        return (int) $st->fetchColumn() > 0;
    };

    if (!$tableExists($pdo, 'menus_cuenta')) {
        throw new RuntimeException('Ejecute primero apply_menus_cuenta.php');
    }

    $sqlPortal = __DIR__ . '/2026_07_10_alerta_ciudadana_menu_portal.sql';
    if (is_readable($sqlPortal)) {
        $pdo->exec((string) file_get_contents($sqlPortal));
    }

    $sqlCuenta = __DIR__ . '/2026_07_10_alerta_ciudadana_menu_cuenta.sql';
    if (!is_readable($sqlCuenta)) {
        throw new RuntimeException('No se encontró 2026_07_10_alerta_ciudadana_menu_cuenta.sql');
    }
    $pdo->exec((string) file_get_contents($sqlCuenta));

    $idMenu = ac_menu_id($pdo, 'mis_alertas');
    if ($idMenu <= 0) {
        throw new RuntimeException('No se pudo registrar el menú mis_alertas');
    }

    $insRol = $pdo->prepare(
        'INSERT INTO menus_cuenta_rol (id_menu, rol, activo)
         VALUES (?, ?, 1)
         ON DUPLICATE KEY UPDATE activo = VALUES(activo)'
    );
    foreach (ac_menu_roles() as $rol) {
        $insRol->execute([$idMenu, $rol]);
    }

    cuenta_menus_invalidar_cache();

    echo json_encode(['ok' => true, 'msg' => 'Menús Alerta Ciudadana configurados'], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
