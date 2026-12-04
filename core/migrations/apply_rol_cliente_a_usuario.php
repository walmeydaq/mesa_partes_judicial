<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';

date_default_timezone_set('America/Lima');
$pdo->exec('SET NAMES utf8mb4');

function rcu_table_exists(PDO $pdo, string $table): bool
{
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.tables
         WHERE table_schema = DATABASE() AND table_name = ?'
    );
    $st->execute([$table]);

    return (int) $st->fetchColumn() > 0;
}

function rcu_row_exists(PDO $pdo, string $codigo): bool
{
    $st = $pdo->prepare('SELECT COUNT(*) FROM usuario_rol_catalogo WHERE codigo = ?');
    $st->execute([$codigo]);

    return (int) $st->fetchColumn() > 0;
}

try {
    // 1) Catálogo de roles: renombrar 'cliente' -> 'usuario' si aún existe.
    if (rcu_table_exists($pdo, 'usuario_rol_catalogo') && rcu_row_exists($pdo, 'cliente')) {
        if (rcu_row_exists($pdo, 'usuario')) {
            // Ya existe 'usuario': elimina la fila obsoleta 'cliente'.
            $pdo->prepare('DELETE FROM usuario_rol_catalogo WHERE codigo = ?')->execute(['cliente']);
        } else {
            $pdo->prepare(
                "UPDATE usuario_rol_catalogo SET codigo = 'usuario', nombre = 'Usuario' WHERE codigo = 'cliente'"
            )->execute();
        }
    }

    // 2) Usuarios y menús por rol (idempotente).
    $sqlFile = __DIR__ . '/2026_07_18_rol_cliente_a_usuario.sql';
    if (!is_readable($sqlFile)) {
        throw new RuntimeException('No se encontró 2026_07_18_rol_cliente_a_usuario.sql');
    }
    if (rcu_table_exists($pdo, 'usuario')) {
        $pdo->exec('UPDATE `usuario` SET `rol` = \'usuario\' WHERE `rol` = \'cliente\'');
    }
    if (rcu_table_exists($pdo, 'menus_cuenta_rol')) {
        $pdo->exec(
            "INSERT INTO `menus_cuenta_rol` (`id_menu`, `rol`, `activo`)
             SELECT `id_menu`, 'usuario', `activo` FROM `menus_cuenta_rol` WHERE `rol` = 'cliente'
             ON DUPLICATE KEY UPDATE `activo` = VALUES(`activo`)"
        );
        $pdo->exec("DELETE FROM `menus_cuenta_rol` WHERE `rol` = 'cliente'");
    }

    // 3) DEFAULT de la columna rol.
    if (rcu_table_exists($pdo, 'usuario')) {
        $stCol = $pdo->query("SHOW COLUMNS FROM usuario LIKE 'rol'");
        $col = $stCol ? $stCol->fetch(PDO::FETCH_ASSOC) : false;
        $default = strtolower((string) ($col['Default'] ?? ''));
        if ($default !== 'usuario') {
            $pdo->exec("ALTER TABLE usuario MODIFY COLUMN rol VARCHAR(32) NOT NULL DEFAULT 'usuario'");
        }
    }

    echo json_encode([
        'ok' => true,
        'msg' => "Rol 'cliente' migrado a 'usuario'",
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    error_log('apply_rol_cliente_a_usuario: ' . $e->getMessage());
    echo json_encode(['ok' => false, 'msg' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
