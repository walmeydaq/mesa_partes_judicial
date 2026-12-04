<?php
declare(strict_types=1);

/**
 * Migración idempotente: Libro de reclamaciones.
 * Uso: php core/migrations/apply_libro_reclamaciones.php
 */

require __DIR__ . '/../db.php';

$pdo->exec('SET NAMES utf8mb4');
date_default_timezone_set('America/Lima');

function lr_table_exists(PDO $pdo, string $table): bool
{
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?'
    );
    $st->execute([$table]);
    return (int) $st->fetchColumn() > 0;
}

function lr_column_exists(PDO $pdo, string $table, string $column): bool
{
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
    );
    $st->execute([$table, $column]);
    return (int) $st->fetchColumn() > 0;
}

try {
    if (!lr_table_exists($pdo, 'libro_reclamacion')) {
        $sqlFile = __DIR__ . '/2026_07_21_libro_reclamaciones.sql';
        $sql = file_get_contents($sqlFile);
        if ($sql === false || trim($sql) === '') {
            throw new RuntimeException('SQL vacío o no encontrado');
        }
        $pdo->exec($sql);
        echo "Tabla libro_reclamacion + menú creados.\n";
    } else {
        echo "Tabla libro_reclamacion ya existe.\n";

        $st = $pdo->prepare('SELECT COUNT(*) FROM menus_admin WHERE current_page = ?');
        $st->execute(['libro_reclamaciones']);
        if ((int) $st->fetchColumn() === 0) {
            $pdo->exec(
                "INSERT INTO `menus_admin` (`nombre`, `url`, `current_page`, `icono`, `orden`, `estado`) VALUES
                ('Libro de reclamaciones', '../libro_reclamaciones/libro_reclamaciones.php', 'libro_reclamaciones', 'fas fa-book', 37, 'activo')"
            );
            $pdo->exec(
                "INSERT IGNORE INTO `usuario_menus_admin` (`id_usuario`, `id_menu`, `puede_ver`, `puede_editar`)
                 SELECT u.id_usuario, m.id_menu, 1, 1
                   FROM `usuario` u
                   JOIN `menus_admin` m ON m.current_page = 'libro_reclamaciones' AND m.estado = 'activo'
                  WHERE u.rol = 'admin'"
            );
            echo "Menú admin agregado.\n";
        } else {
            echo "Menú admin ya existe.\n";
        }
    }

    if (lr_table_exists($pdo, 'configuracion')) {
        $cols = [
            'libro_razon_social' => "VARCHAR(200) NOT NULL DEFAULT ''",
            'libro_ruc' => "VARCHAR(11) NOT NULL DEFAULT ''",
            'libro_direccion' => "VARCHAR(255) NOT NULL DEFAULT ''",
            'libro_distrito' => "VARCHAR(100) NOT NULL DEFAULT ''",
            'libro_provincia' => "VARCHAR(100) NOT NULL DEFAULT 'Chincha'",
            'libro_departamento' => "VARCHAR(100) NOT NULL DEFAULT 'Ica'",
        ];
        foreach ($cols as $col => $def) {
            if (!lr_column_exists($pdo, 'configuracion', $col)) {
                $pdo->exec("ALTER TABLE `configuracion` ADD COLUMN `{$col}` {$def}");
                echo "Columna configuracion.{$col} agregada.\n";
            }
        }
    }

    echo "OK libro_reclamaciones.\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'Error: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
