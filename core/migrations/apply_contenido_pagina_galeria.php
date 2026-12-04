<?php
declare(strict_types=1);

/**
 * Tabla contenido_pagina_imagen + migrar imagen principal a galería.
 * Idempotente.
 */
require __DIR__ . '/../db.php';
date_default_timezone_set('America/Lima');
$pdo->exec('SET NAMES utf8mb4');

function cont_galeria_table_exists(PDO $pdo, string $table): bool
{
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?'
    );
    $st->execute([$table]);
    return (int) $st->fetchColumn() > 0;
}

try {
    if (!cont_galeria_table_exists($pdo, 'contenido_pagina')) {
        echo "Tabla contenido_pagina no existe; abortado.\n";
        exit(0);
    }

    if (!cont_galeria_table_exists($pdo, 'contenido_pagina_imagen')) {
        $pdo->exec(
            "CREATE TABLE `contenido_pagina_imagen` (
              `id_imagen` int(11) NOT NULL AUTO_INCREMENT,
              `id_contenido` int(11) NOT NULL,
              `url_imagen` varchar(255) NOT NULL,
              `orden` int(11) NOT NULL DEFAULT 0,
              `estado` enum('activo','inactivo') NOT NULL DEFAULT 'activo',
              `fecha_registro` datetime NOT NULL DEFAULT current_timestamp(),
              PRIMARY KEY (`id_imagen`),
              KEY `idx_contenido_pagina_imagen_contenido` (`id_contenido`, `orden`),
              CONSTRAINT `fk_contenido_pagina_imagen_contenido`
                FOREIGN KEY (`id_contenido`) REFERENCES `contenido_pagina` (`id_contenido`)
                ON DELETE CASCADE ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"
        );
        echo "Tabla contenido_pagina_imagen creada.\n";
    } else {
        echo "Tabla contenido_pagina_imagen ya existe.\n";
    }

    $migrados = $pdo->exec(
        "INSERT INTO `contenido_pagina_imagen` (`id_contenido`, `url_imagen`, `orden`, `estado`)
         SELECT c.`id_contenido`, c.`imagen`, 1, 'activo'
         FROM `contenido_pagina` c
         WHERE c.`imagen` IS NOT NULL
           AND c.`imagen` <> ''
           AND NOT EXISTS (
             SELECT 1 FROM `contenido_pagina_imagen` g
             WHERE g.`id_contenido` = c.`id_contenido` AND g.`url_imagen` = c.`imagen`
           )"
    );
    echo 'Imágenes principales migradas a galería: ' . (int) $migrados . "\n";

    $dir = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'img' . DIRECTORY_SEPARATOR . 'contenido_pagina';
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
        echo "Carpeta img/contenido_pagina creada.\n";
    }

    echo "Migración contenido_pagina_galeria completada.\n";
} catch (Throwable $e) {
    error_log('apply_contenido_pagina_galeria: ' . $e->getMessage());
    http_response_code(500);
    echo 'Error: ' . $e->getMessage() . "\n";
    exit(1);
}
