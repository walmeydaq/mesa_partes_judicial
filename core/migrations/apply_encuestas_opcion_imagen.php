<?php
declare(strict_types=1);

/**
 * Migración idempotente: imagen opcional en opciones de encuesta.
 * Uso: php core/migrations/apply_encuestas_opcion_imagen.php
 */

require __DIR__ . '/../db.php';

$pdo->exec('SET NAMES utf8mb4');
date_default_timezone_set('America/Lima');

function enc_op_img_col_exists(PDO $pdo, string $table, string $column): bool
{
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
    );
    $st->execute([$table, $column]);
    return (int) $st->fetchColumn() > 0;
}

try {
    if (!enc_op_img_col_exists($pdo, 'encuesta_opcion', 'url_imagen')) {
        $pdo->exec(
            "ALTER TABLE `encuesta_opcion`
             ADD COLUMN `url_imagen` varchar(255) NOT NULL DEFAULT '' AFTER `texto`"
        );
        echo "Columna encuesta_opcion.url_imagen agregada.\n";
    } else {
        echo "Columna encuesta_opcion.url_imagen ya existe.\n";
    }

    $dir = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'img' . DIRECTORY_SEPARATOR . 'encuestas' . DIRECTORY_SEPARATOR . 'opciones';
    if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
        throw new RuntimeException('No se pudo crear img/encuestas/opciones');
    }

    echo "OK encuestas_opcion_imagen.\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'Error: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
