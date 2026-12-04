<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';

function oferta_trabajo_table_exists(PDO $pdo, string $table): bool
{
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?'
    );
    $st->execute([$table]);
    return (int) $st->fetchColumn() > 0;
}

try {
    $sqlFile = __DIR__ . '/2026_06_30_ofertas_trabajo.sql';
    if (!is_file($sqlFile)) {
        throw new RuntimeException('No se encontró 2026_06_30_ofertas_trabajo.sql');
    }

    if (!oferta_trabajo_table_exists($pdo, 'oferta_trabajo')) {
        $sql = file_get_contents($sqlFile);
        if ($sql === false || trim($sql) === '') {
            throw new RuntimeException('SQL de ofertas_trabajo vacío');
        }
        $pdo->exec($sql);
    } else {
        $st = $pdo->prepare('SELECT COUNT(*) FROM menus_admin WHERE current_page = ?');
        $st->execute(['ofertas_trabajo']);
        if ((int) $st->fetchColumn() === 0) {
            $pdo->exec(
                "INSERT INTO `menus_admin` (`nombre`, `url`, `current_page`, `icono`, `orden`, `estado`) VALUES
                ('Ofertas de trabajo', '../ofertas_trabajo/ofertas_trabajo.php', 'ofertas_trabajo', 'fas fa-briefcase', 35, 'activo')"
            );
            $pdo->exec(
                "INSERT IGNORE INTO `usuario_menus_admin` (`id_usuario`, `id_menu`, `puede_ver`, `puede_editar`)
                 SELECT u.id_usuario, m.id_menu, 1, 1
                   FROM `usuario` u
                   JOIN `menus_admin` m ON m.current_page = 'ofertas_trabajo' AND m.estado = 'activo'
                  WHERE u.rol = 'admin'"
            );
        }
    }

    echo json_encode(['ok' => true, 'msg' => 'Módulo ofertas_trabajo aplicado'], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
