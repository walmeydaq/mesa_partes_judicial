<?php
declare(strict_types=1);

/**
 * Migración idempotente: Newsletter (suscriptores + campañas + menú).
 * Uso: php core/migrations/apply_newsletter.php
 */

require __DIR__ . '/../db.php';

$pdo->exec('SET NAMES utf8mb4');
date_default_timezone_set('America/Lima');

function nl_table_exists(PDO $pdo, string $table): bool
{
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?'
    );
    $st->execute([$table]);
    return (int) $st->fetchColumn() > 0;
}

try {
    $sqlFile = __DIR__ . '/2026_07_26_newsletter.sql';
    $sql = file_get_contents($sqlFile);
    if ($sql === false || trim($sql) === '') {
        throw new RuntimeException('SQL vacío o no encontrado');
    }

    if (!nl_table_exists($pdo, 'newsletter_suscriptor') || !nl_table_exists($pdo, 'newsletter_campana')) {
        $pdo->exec($sql);
        echo "Tablas newsletter + menú creados/actualizados.\n";
    } else {
        echo "Tablas newsletter ya existen.\n";

        $st = $pdo->prepare('SELECT COUNT(*) FROM menus_admin WHERE current_page = ?');
        $st->execute(['newsletter']);
        if ((int) $st->fetchColumn() === 0) {
            $pdo->exec(
                "INSERT INTO `menus_admin` (`nombre`, `url`, `current_page`, `icono`, `orden`, `estado`) VALUES
                ('Newsletter', '../newsletter/newsletter.php', 'newsletter', 'fas fa-newspaper', 44, 'activo')"
            );
            $pdo->exec(
                "INSERT IGNORE INTO `usuario_menus_admin` (`id_usuario`, `id_menu`, `puede_ver`, `puede_editar`)
                 SELECT u.id_usuario, m.id_menu, 1, 1
                   FROM `usuario` u
                   JOIN `menus_admin` m ON m.current_page = 'newsletter' AND m.estado = 'activo'
                  WHERE u.rol = 'admin'"
            );
            echo "Menú admin agregado.\n";
        } else {
            echo "Menú admin ya existe.\n";
        }
    }

    echo "OK apply_newsletter\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'Error: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
