<?php
declare(strict_types=1);

/**
 * Renombra historia_chincha → conoce_chincha en contenido_pagina y menus_portal.
 * Idempotente.
 */
require __DIR__ . '/../db.php';
date_default_timezone_set('America/Lima');
$pdo->exec('SET NAMES utf8mb4');

function conoce_table_exists(PDO $pdo, string $table): bool
{
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?'
    );
    $st->execute([$table]);
    return (int) $st->fetchColumn() > 0;
}

try {
    if (!conoce_table_exists($pdo, 'contenido_pagina')) {
        echo "Tabla contenido_pagina no existe; nada que migrar.\n";
        exit(0);
    }

    $nSec = $pdo->exec(
        "UPDATE `contenido_pagina`
         SET `seccion` = 'conoce_chincha'
         WHERE `seccion` = 'historia_chincha'"
    );
    echo 'contenido_pagina.seccion actualizadas: ' . (int) $nSec . "\n";

    // Evitar choque si ya existe conoce_chincha como slug
    $stDup = $pdo->query(
        "SELECT COUNT(*) FROM `contenido_pagina` WHERE `slug` = 'conoce_chincha'"
    );
    $yaExisteSlug = (int) $stDup->fetchColumn() > 0;
    if (!$yaExisteSlug) {
        $nSlug = $pdo->exec(
            "UPDATE `contenido_pagina`
             SET `slug` = 'conoce_chincha'
             WHERE `slug` = 'historia_chincha'"
        );
        echo 'contenido_pagina.slug actualizados: ' . (int) $nSlug . "\n";
    } else {
        // Si quedó un registro viejo con slug historia_chincha y ya hay conoce_chincha, borrar el viejo solo si es duplicado de sección
        $pdo->exec(
            "DELETE FROM `contenido_pagina`
             WHERE `slug` = 'historia_chincha' AND `seccion` = 'conoce_chincha'"
        );
        echo "Slug conoce_chincha ya existía; se limpió historia_chincha duplicado si aplicaba.\n";
    }

    $nTit = $pdo->exec(
        "UPDATE `contenido_pagina`
         SET
           `titulo` = CASE
             WHEN `titulo` = 'Historia de Chincha' THEN 'Conoce Chincha'
             ELSE `titulo`
           END,
           `meta_titulo` = CASE
             WHEN `meta_titulo` LIKE 'Historia de Chincha%' THEN REPLACE(`meta_titulo`, 'Historia de Chincha', 'Conoce Chincha')
             ELSE `meta_titulo`
           END
         WHERE `seccion` = 'conoce_chincha'
           AND (
             `titulo` = 'Historia de Chincha'
             OR `meta_titulo` LIKE 'Historia de Chincha%'
           )"
    );
    echo 'contenido_pagina títulos/meta: ' . (int) $nTit . "\n";

    if (conoce_table_exists($pdo, 'menus_portal')) {
        $nMenu = $pdo->exec(
            "UPDATE `menus_portal`
             SET
               `nombre` = 'Conoce Chincha',
               `seccion` = 'conoce_chincha',
               `url` = '/conoce_chincha'
             WHERE `url` IN ('/historia_chincha', 'historia_chincha.php', '/historia_chincha.php', 'historia_chincha')
                OR `seccion` = 'historia_chincha'"
        );
        echo 'menus_portal actualizados: ' . (int) $nMenu . "\n";
    }

    echo "Migración conoce_chincha_rename completada.\n";
} catch (Throwable $e) {
    error_log('apply_conoce_chincha_rename: ' . $e->getMessage());
    http_response_code(500);
    echo 'Error: ' . $e->getMessage() . "\n";
    exit(1);
}
