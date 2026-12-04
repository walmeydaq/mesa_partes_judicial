<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';
date_default_timezone_set('America/Lima');
$pdo->exec('SET NAMES utf8mb4');

try {
    $st = $pdo->prepare("SELECT id_menu, nombre, url, estado FROM menus_admin WHERE current_page = 'cupones' LIMIT 1");
    $st->execute();
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        $ordenRef = (int) $pdo->query(
            "SELECT COALESCE(MAX(orden), 20) FROM menus_admin WHERE current_page IN ('afiliados_dir','directorio_planes','afiliados')"
        )->fetchColumn();
        $orden = $ordenRef + 1;
        $pdo->exec(
            "INSERT INTO menus_admin (nombre, url, current_page, icono, orden, estado)
             VALUES ('Cupones', '/admin/cupones', 'cupones', 'fas fa-ticket-alt', {$orden}, 'activo')"
        );
        $idMenu = (int) $pdo->lastInsertId();
        $accion = 'insertado';
    } else {
        $idMenu = (int) $row['id_menu'];
        $pdo->prepare(
            "UPDATE menus_admin
                SET nombre = 'Cupones',
                    url = '/admin/cupones',
                    icono = 'fas fa-ticket-alt',
                    estado = 'activo'
              WHERE id_menu = ?"
        )->execute([$idMenu]);
        $accion = 'reactivado';
    }

    $hasGiros = (int) $pdo->query(
        "SELECT COUNT(*) FROM information_schema.TABLES
          WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'menus_admin_giros'"
    )->fetchColumn() > 0;

    $girosLinked = 0;
    if ($hasGiros && $idMenu > 0) {
        $giros = $pdo->query('SELECT id_giro FROM giros')->fetchAll(PDO::FETCH_COLUMN);
        $hasOrden = (int) $pdo->query(
            "SELECT COUNT(*) FROM information_schema.COLUMNS
              WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'menus_admin_giros' AND COLUMN_NAME = 'orden'"
        )->fetchColumn() > 0;

        foreach ($giros as $idGiro) {
            $idGiro = (int) $idGiro;
            $chk = $pdo->prepare('SELECT 1 FROM menus_admin_giros WHERE id_menu = ? AND id_giro = ? LIMIT 1');
            $chk->execute([$idMenu, $idGiro]);
            if ($chk->fetchColumn()) {
                continue;
            }
            if ($hasOrden) {
                $max = $pdo->prepare('SELECT COALESCE(MAX(orden), 0) FROM menus_admin_giros WHERE id_giro = ?');
                $max->execute([$idGiro]);
                $ordenG = (int) $max->fetchColumn() + 1;
                $pdo->prepare('INSERT INTO menus_admin_giros (id_menu, id_giro, orden) VALUES (?, ?, ?)')
                    ->execute([$idMenu, $idGiro, $ordenG]);
            } else {
                $pdo->prepare('INSERT INTO menus_admin_giros (id_menu, id_giro) VALUES (?, ?)')
                    ->execute([$idMenu, $idGiro]);
            }
            $girosLinked++;
        }
    }

    $pdo->prepare(
        "INSERT IGNORE INTO usuario_menus_admin (id_usuario, id_menu, puede_ver, puede_editar)
         SELECT u.id_usuario, ?, 1, 1
           FROM usuario u
          WHERE u.rol = 'admin' AND u.estado = 'activo'"
    )->execute([$idMenu]);

    echo json_encode([
        'ok' => true,
        'msg' => "Menú Cupones {$accion}",
        'id_menu' => $idMenu,
        'giros_nuevos' => $girosLinked,
        'estado' => 'activo',
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
