<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';
date_default_timezone_set('America/Lima');
$pdo->exec('SET NAMES utf8mb4');

$tableExists = static function (PDO $pdo, string $table): bool {
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.tables
         WHERE table_schema = DATABASE() AND table_name = ?'
    );
    $st->execute([$table]);
    return (int) $st->fetchColumn() > 0;
};

$colExists = static function (PDO $pdo, string $table, string $column): bool {
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.columns
         WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?'
    );
    $st->execute([$table, $column]);
    return (int) $st->fetchColumn() > 0;
};

try {
    if ($tableExists($pdo, 'directorio_publicacion') && !$colExists($pdo, 'directorio_publicacion', 'visitas')) {
        $pdo->exec(
            'ALTER TABLE `directorio_publicacion`
             ADD COLUMN `visitas` INT(10) UNSIGNED NOT NULL DEFAULT 0 AFTER `estado`'
        );
        echo "Columna visitas agregada.\n";
    } else {
        echo "Columna visitas OK.\n";
    }

    if (!$tableExists($pdo, 'noticia_visita_historial')) {
        $pdo->exec(
            "CREATE TABLE `noticia_visita_historial` (
              `id_historial` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
              `id_publicacion` INT(11) NOT NULL,
              `id_usuario` INT(11) DEFAULT NULL,
              `ip` VARCHAR(45) NOT NULL,
              `fecha_visita` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id_historial`),
              KEY `idx_nvh_usuario_fecha` (`id_usuario`, `fecha_visita`),
              KEY `idx_nvh_publicacion` (`id_publicacion`),
              KEY `idx_nvh_fecha` (`fecha_visita`),
              KEY `idx_nvh_usuario_pub_fecha` (`id_usuario`, `id_publicacion`, `fecha_visita`),
              KEY `idx_nvh_ip_pub_fecha` (`ip`, `id_publicacion`, `fecha_visita`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
        echo "Tabla noticia_visita_historial creada.\n";
    } else {
        echo "Tabla noticia_visita_historial OK.\n";
    }

    $fkPub = (int) $pdo->query(
        "SELECT COUNT(*) FROM information_schema.table_constraints
         WHERE table_schema = DATABASE()
           AND table_name = 'noticia_visita_historial'
           AND constraint_name = 'fk_nvh_publicacion'"
    )->fetchColumn();
    if ($fkPub === 0 && $tableExists($pdo, 'noticia_visita_historial')) {
        try {
            $pdo->exec(
                'ALTER TABLE `noticia_visita_historial`
                 ADD CONSTRAINT `fk_nvh_publicacion`
                 FOREIGN KEY (`id_publicacion`) REFERENCES `directorio_publicacion`(`id_publicacion`)
                 ON DELETE CASCADE ON UPDATE CASCADE'
            );
            echo "FK publicacion OK.\n";
        } catch (Throwable $e) {
            echo 'FK publicacion omitida: ' . $e->getMessage() . "\n";
        }
    }

    echo "Migración noticia_visitas completada.\n";
} catch (Throwable $e) {
    error_log('apply_noticia_visitas: ' . $e->getMessage());
    http_response_code(500);
    echo 'Error: ' . $e->getMessage() . "\n";
    exit(1);
}
