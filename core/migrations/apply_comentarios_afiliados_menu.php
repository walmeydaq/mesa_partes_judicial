<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';
require_once __DIR__ . '/../../includes/cuenta_menus_helper.php';

date_default_timezone_set('America/Lima');

function ca_menu_id(PDO $pdo, string $slug): int
{
    $st = $pdo->prepare('SELECT id_menu FROM menus_cuenta WHERE slug = ? LIMIT 1');
    $st->execute([$slug]);
    return (int) $st->fetchColumn();
}

/** @return list<string> */
function ca_roles_con_comentarios(): array
{
    return ['usuario', 'admin', 'afiliado'];
}

try {
    if (!function_exists('mc_table_exists')) {
        function mc_table_exists(PDO $pdo, string $table): bool
        {
            $st = $pdo->prepare(
                'SELECT COUNT(*) FROM information_schema.tables
                 WHERE table_schema = DATABASE() AND table_name = ?'
            );
            $st->execute([$table]);
            return (int) $st->fetchColumn() > 0;
        }
    }

    if (!mc_table_exists($pdo, 'menus_cuenta')) {
        throw new RuntimeException('Ejecute primero apply_menus_cuenta.php');
    }

    $sqlFile = __DIR__ . '/2026_07_10_comentarios_afiliados_menu.sql';
    if (!is_readable($sqlFile)) {
        throw new RuntimeException('No se encontró 2026_07_10_comentarios_afiliados_menu.sql');
    }
    $pdo->exec((string) file_get_contents($sqlFile));

    $idMenu = ca_menu_id($pdo, 'comentarios_afiliados');
    if ($idMenu <= 0) {
        throw new RuntimeException('No se pudo registrar el menú comentarios_afiliados');
    }

    $insRol = $pdo->prepare(
        'INSERT INTO menus_cuenta_rol (id_menu, rol, activo)
         VALUES (?, ?, 1)
         ON DUPLICATE KEY UPDATE activo = VALUES(activo)'
    );

    foreach (ca_roles_con_comentarios() as $rol) {
        $insRol->execute([$idMenu, $rol]);
    }

    cuenta_menus_invalidar_cache();

    echo json_encode(['ok' => true, 'msg' => 'Menú comentarios_afiliados configurado'], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
