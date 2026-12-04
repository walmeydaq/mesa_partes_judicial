<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';
date_default_timezone_set('America/Lima');
$pdo->exec('SET NAMES utf8mb4');

$colExists = static function (PDO $pdo, string $table, string $column): bool {
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.columns
         WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?'
    );
    $st->execute([$table, $column]);
    return (int) $st->fetchColumn() > 0;
};

$indexExists = static function (PDO $pdo, string $table, string $index): bool {
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.statistics
         WHERE table_schema = DATABASE() AND table_name = ? AND index_name = ?'
    );
    $st->execute([$table, $index]);
    return (int) $st->fetchColumn() > 0;
};

try {
    if (!$colExists($pdo, 'contenido_pagina', 'seccion')) {
        $pdo->exec(
            "ALTER TABLE `contenido_pagina`
             ADD COLUMN `seccion` VARCHAR(80) NOT NULL DEFAULT '' AFTER `slug`"
        );
        echo "Columna seccion OK.\n";
    } else {
        echo "Columna seccion ya existe.\n";
    }

    if (!$colExists($pdo, 'contenido_pagina', 'imagen')) {
        $pdo->exec(
            "ALTER TABLE `contenido_pagina`
             ADD COLUMN `imagen` VARCHAR(255) DEFAULT NULL AFTER `contenido_html`"
        );
        echo "Columna imagen OK.\n";
    } else {
        echo "Columna imagen ya existe.\n";
    }

    if (!$colExists($pdo, 'contenido_pagina', 'orden')) {
        $pdo->exec(
            "ALTER TABLE `contenido_pagina`
             ADD COLUMN `orden` INT(11) NOT NULL DEFAULT 0 AFTER `estado`"
        );
        echo "Columna orden OK.\n";
    } else {
        echo "Columna orden ya existe.\n";
    }

    if (!$indexExists($pdo, 'contenido_pagina', 'idx_contenido_seccion_orden')) {
        $pdo->exec(
            'ALTER TABLE `contenido_pagina`
             ADD KEY `idx_contenido_seccion_orden` (`seccion`, `orden`, `titulo`)'
        );
        echo "Índice seccion/orden OK.\n";
    }

    $pdo->exec(
        "UPDATE `contenido_pagina`
         SET `seccion` = 'historia_chincha', `orden` = IF(`orden` = 0, 1, `orden`)
         WHERE `slug` = 'historia_chincha' AND (`seccion` = '' OR `seccion` IS NULL)"
    );
    $pdo->exec(
        "UPDATE `contenido_pagina`
         SET `seccion` = 'comunidad', `orden` = IF(`orden` = 0, 1, `orden`)
         WHERE `slug` = 'comunidad' AND (`seccion` = '' OR `seccion` IS NULL)"
    );

    echo "Migración contenido_pagina_seccion_imagen completada.\n";
} catch (Throwable $e) {
    error_log('apply_contenido_pagina_seccion_imagen: ' . $e->getMessage());
    http_response_code(500);
    echo 'Error: ' . $e->getMessage() . "\n";
    exit(1);
}
