<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';

date_default_timezone_set('America/Lima');

function mmf_table_exists(PDO $pdo, string $table): bool
{
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.tables
         WHERE table_schema = DATABASE() AND table_name = ?'
    );
    $st->execute([$table]);

    return (int) $st->fetchColumn() > 0;
}

try {
    if (!mmf_table_exists($pdo, 'menus_cuenta') || !mmf_table_exists($pdo, 'menus_cuenta_rol')) {
        throw new RuntimeException('Faltan tablas menus_cuenta / menus_cuenta_rol. Ejecuta apply_menus_cuenta.php primero.');
    }

    $pdo->prepare(
        "INSERT INTO menus_cuenta (slug, nombre, icono, grupo, orden, estado, es_sistema)
         VALUES ('mis_facturaciones', 'Mis Facturaciones', 'fa-file-invoice-dollar', 'principal', 3, 'activo', 1)
         ON DUPLICATE KEY UPDATE nombre = VALUES(nombre), icono = VALUES(icono)"
    )->execute();

    $stId = $pdo->prepare('SELECT id_menu FROM menus_cuenta WHERE slug = ? LIMIT 1');
    $stId->execute(['mis_facturaciones']);
    $idMenu = (int) $stId->fetchColumn();

    if ($idMenu > 0) {
        $insRol = $pdo->prepare(
            'INSERT INTO menus_cuenta_rol (id_menu, rol, activo)
             VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE activo = VALUES(activo)'
        );
        // Disponible para quienes pueden comprar: usuario, afiliado y admin.
        $activos = ['usuario' => 1, 'afiliado' => 1, 'admin' => 1, 'asociado' => 0, 'repartidor' => 0];
        foreach ($activos as $rol => $activo) {
            $insRol->execute([$idMenu, $rol, $activo]);
        }
    }

    require_once __DIR__ . '/../../includes/cuenta_menus_helper.php';
    cuenta_menus_invalidar_cache($pdo);

    echo json_encode(['ok' => true, 'msg' => 'Menú Mis Facturaciones configurado'], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
