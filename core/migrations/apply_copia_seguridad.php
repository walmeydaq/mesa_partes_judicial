<?php
declare(strict_types=1);

/**
 * Idempotente: tabla copia_seguridad, menú admin y carpeta core/backups.
 * Uso: php core/migrations/apply_copia_seguridad.php
 */

require __DIR__ . '/../db.php';

$pdo->exec('SET NAMES utf8mb4');
date_default_timezone_set('America/Lima');

function copia_seg_table_exists(PDO $pdo, string $table): bool
{
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?'
    );
    $st->execute([$table]);
    return (int) $st->fetchColumn() > 0;
}

function copia_seg_ensure_backups_dir(): void
{
    $dir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'backups';
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    $ht = $dir . DIRECTORY_SEPARATOR . '.htaccess';
    if (!is_file($ht)) {
        file_put_contents(
            $ht,
            "# Sin acceso HTTP a copias de seguridad\n"
            . "Options -Indexes\n"
            . "<IfModule mod_authz_core.c>\n"
            . "  Require all denied\n"
            . "</IfModule>\n"
            . "<IfModule !mod_authz_core.c>\n"
            . "  Deny from all\n"
            . "</IfModule>\n"
        );
    }
    $gi = $dir . DIRECTORY_SEPARATOR . '.gitignore';
    if (!is_file($gi)) {
        file_put_contents($gi, "*\n!.htaccess\n!.gitignore\n");
    }
}

try {
    copia_seg_ensure_backups_dir();

    if (!copia_seg_table_exists($pdo, 'copia_seguridad')) {
        $sqlFile = __DIR__ . '/2026_09_14_copia_seguridad.sql';
        $sql = file_get_contents($sqlFile);
        if ($sql === false || trim($sql) === '') {
            throw new RuntimeException('SQL vacío o no encontrado');
        }
        $pdo->exec($sql);
        echo "Tabla copia_seguridad + menú creados.\n";
    } else {
        echo "Tabla copia_seguridad ya existe.\n";
    }

    $st = $pdo->prepare('SELECT COUNT(*) FROM menus_admin WHERE current_page = ?');
    $st->execute(['copias_seguridad']);
    if ((int) $st->fetchColumn() === 0) {
        $orden = (int) $pdo->query('SELECT COALESCE(MAX(orden), 0) + 1 FROM menus_admin')->fetchColumn();
        $pdo->prepare(
            "INSERT INTO `menus_admin` (`nombre`, `url`, `current_page`, `icono`, `orden`, `estado`)
             VALUES ('Copias de seguridad', '../copias_seguridad/copias_seguridad.php', 'copias_seguridad', 'fas fa-hard-drive', ?, 'activo')"
        )->execute([$orden]);
        $pdo->exec(
            "INSERT IGNORE INTO `usuario_menus_admin` (`id_usuario`, `id_menu`, `puede_ver`, `puede_editar`)
             SELECT u.id_usuario, m.id_menu, 1, 1
               FROM `usuario` u
               JOIN `menus_admin` m ON m.current_page = 'copias_seguridad' AND m.estado = 'activo'
              WHERE u.rol = 'admin'"
        );
        echo "Menú admin agregado.\n";
    } else {
        $pdo->prepare(
            "UPDATE menus_admin
             SET nombre = 'Copias de seguridad',
                 url = '../copias_seguridad/copias_seguridad.php',
                 icono = 'fas fa-hard-drive',
                 estado = 'activo'
             WHERE current_page = 'copias_seguridad'"
        )->execute();
        $pdo->exec(
            "INSERT IGNORE INTO `usuario_menus_admin` (`id_usuario`, `id_menu`, `puede_ver`, `puede_editar`)
             SELECT u.id_usuario, m.id_menu, 1, 1
               FROM `usuario` u
               JOIN `menus_admin` m ON m.current_page = 'copias_seguridad' AND m.estado = 'activo'
              WHERE u.rol = 'admin'"
        );
        echo "Menú admin ya existía (actualizado).\n";
    }

    echo "OK copias de seguridad.\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'Error: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
