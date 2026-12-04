<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';

$pdo->exec('SET NAMES utf8mb4');

function trabaja_table_exists(PDO $pdo, string $table): bool
{
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?'
    );
    $st->execute([$table]);
    return (int) $st->fetchColumn() > 0;
}

try {
    $sqlFile = __DIR__ . '/2026_07_15_trabaja_con_nosotros.sql';
    if (!is_file($sqlFile)) {
        throw new RuntimeException('No se encontró 2026_07_15_trabaja_con_nosotros.sql');
    }

    if (!trabaja_table_exists($pdo, 'trabaja_puesto')) {
        $sql = file_get_contents($sqlFile);
        if ($sql === false || trim($sql) === '') {
            throw new RuntimeException('SQL vacío');
        }
        $pdo->exec($sql);
        echo "Tablas trabaja_* creadas + seed + menú.\n";
    } else {
        echo "Tablas trabaja_* ya existen.\n";

        $seeds = [
            ['Influence', 'influence'],
            ['Diseñador Gráfico', 'disenador-grafico'],
            ['Programador', 'programador'],
            ['Apoyo Administrativo', 'apoyo-administrativo'],
            ['Practicante', 'practicante'],
            ['Reportero', 'reportero'],
            ['Vendedor', 'vendedor'],
            ['Operador de Sistemas', 'operador-de-sistemas'],
            ['Cajero', 'cajero'],
        ];
        $ins = $pdo->prepare(
            'INSERT INTO trabaja_puesto (nombre, slug, estado)
             VALUES (:n, :s, \'vigente\')
             ON DUPLICATE KEY UPDATE nombre = VALUES(nombre)'
        );
        foreach ($seeds as [$nombre, $slug]) {
            $ins->execute([':n' => $nombre, ':s' => $slug]);
        }
        echo "Seed de puestos verificado.\n";

        $st = $pdo->prepare('SELECT COUNT(*) FROM menus_admin WHERE current_page = ?');
        $st->execute(['trabaja_con_nosotros']);
        if ((int) $st->fetchColumn() === 0) {
            $pdo->exec(
                "INSERT INTO `menus_admin` (`nombre`, `url`, `current_page`, `icono`, `orden`, `estado`) VALUES
                ('Trabaja con nosotros', '../trabaja_con_nosotros/trabaja_con_nosotros.php', 'trabaja_con_nosotros', 'fas fa-user-tie', 36, 'activo')"
            );
            $pdo->exec(
                "INSERT IGNORE INTO `usuario_menus_admin` (`id_usuario`, `id_menu`, `puede_ver`, `puede_editar`)
                 SELECT u.id_usuario, m.id_menu, 1, 1
                   FROM `usuario` u
                   JOIN `menus_admin` m ON m.current_page = 'trabaja_con_nosotros' AND m.estado = 'activo'
                  WHERE u.rol = 'admin'"
            );
            echo "Menú admin agregado.\n";
        } else {
            echo "Menú admin ya existe.\n";
        }
    }

    $dir = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'trabaja_cv';
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
        echo "Carpeta uploads/trabaja_cv creada.\n";
    }

    echo "OK trabaja_con_nosotros.\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'Error: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
