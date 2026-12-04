<?php
declare(strict_types=1);

/**
 * Aplica documentación de URLs cortas de afiliados (sin cambios de esquema).
 * Ejecutar una vez: php core/migrations/apply_directorio_afiliado_url_corta.php
 */

require __DIR__ . '/../db.php';
require_once __DIR__ . '/../../includes/directorio_horario_helper.php';

$reservados = directorio_afiliado_slugs_reservados();
$placeholders = implode(',', array_fill(0, count($reservados), '?'));
$sql = 'SELECT id_afiliado, slug, nombre_comercial FROM directorio_afiliados WHERE slug IN (' . $placeholders . ')';
$st = $pdo->prepare($sql);
$st->execute($reservados);
$conflictos = $st->fetchAll(PDO::FETCH_ASSOC);

echo "URLs de afiliados: /{slug}/ (sin prefijo /afiliado/)\n";
echo "Redirección 301: /afiliado/{slug}/ → /{slug}/\n\n";

if ($conflictos === []) {
    echo "No hay slugs de afiliados en conflicto con rutas reservadas.\n";
    exit(0);
}

echo "ADVERTENCIA: slugs en conflicto con rutas del sitio:\n";
foreach ($conflictos as $row) {
    echo sprintf(
        "  - id=%d slug=%s (%s)\n",
        (int) $row['id_afiliado'],
        (string) $row['slug'],
        (string) $row['nombre_comercial']
    );
}
exit(1);
