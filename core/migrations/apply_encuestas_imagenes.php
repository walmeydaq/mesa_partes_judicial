<?php
declare(strict_types=1);

/**
 * Migración idempotente: imágenes opcionales en encuesta y preguntas.
 * Uso: php core/migrations/apply_encuestas_imagenes.php
 */

require __DIR__ . '/../db.php';

$pdo->exec('SET NAMES utf8mb4');
date_default_timezone_set('America/Lima');

function enc_img_col_exists(PDO $pdo, string $table, string $column): bool
{
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
    );
    $st->execute([$table, $column]);
    return (int) $st->fetchColumn() > 0;
}

try {
    if (!enc_img_col_exists($pdo, 'encuesta', 'url_imagen')) {
        $pdo->exec(
            "ALTER TABLE `encuesta`
             ADD COLUMN `url_imagen` varchar(255) NOT NULL DEFAULT '' AFTER `descripcion`"
        );
        echo "Columna encuesta.url_imagen agregada.\n";
    } else {
        echo "Columna encuesta.url_imagen ya existe.\n";
    }

    if (!enc_img_col_exists($pdo, 'encuesta_pregunta', 'url_imagen')) {
        $pdo->exec(
            "ALTER TABLE `encuesta_pregunta`
             ADD COLUMN `url_imagen` varchar(255) NOT NULL DEFAULT '' AFTER `enunciado`"
        );
        echo "Columna encuesta_pregunta.url_imagen agregada.\n";
    } else {
        echo "Columna encuesta_pregunta.url_imagen ya existe.\n";
    }

    $root = dirname(__DIR__, 2);
    foreach (['img/encuestas', 'img/encuestas/preguntas'] as $rel) {
        $dir = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
        if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new RuntimeException('No se pudo crear ' . $rel);
        }
    }

    echo "OK encuestas_imagenes.\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'Error: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
