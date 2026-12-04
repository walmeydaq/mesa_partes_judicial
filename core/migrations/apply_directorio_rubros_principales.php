<?php
declare(strict_types=1);

/**
 * Seed: 30 rubros principales del directorio comercial.
 * Idempotente: upsert por slug único.
 */

require __DIR__ . '/../db.php';
require_once __DIR__ . '/../../includes/cache_helper.php';

$pdo->exec('SET NAMES utf8mb4');

$rubros = [
    ['Restaurantes', 'restaurantes', 'fa-utensils', 1, 1],
    ['Pollerías y chifas', 'pollerias-chifas', 'fa-drumstick-bite', 2, 1],
    ['Cafeterías', 'cafeterias', 'fa-mug-hot', 3, 1],
    ['Pizzerías', 'pizzerias', 'fa-pizza-slice', 4, 0],
    ['Panaderías y pastelerías', 'panaderias-pastelerias', 'fa-bread-slice', 5, 1],
    ['Bodegas y minimarkets', 'bodegas-minimarkets', 'fa-store', 6, 1],
    ['Supermercados', 'supermercados', 'fa-basket-shopping', 7, 1],
    ['Ferreterías', 'ferreterias', 'fa-screwdriver-wrench', 8, 1],
    ['Farmacias', 'farmacias', 'fa-pills', 9, 1],
    ['Clínicas y consultorios', 'clinicas-consultorios', 'fa-stethoscope', 10, 1],
    ['Laboratorios clínicos', 'laboratorios-clinicos', 'fa-flask', 11, 0],
    ['Odontología', 'odontologia', 'fa-tooth', 12, 0],
    ['Ópticas', 'opticas', 'fa-glasses', 13, 0],
    ['Veterinarias', 'veterinarias', 'fa-paw', 14, 0],
    ['Hoteles y hostales', 'hoteles-hostales', 'fa-hotel', 15, 1],
    ['Hospedajes', 'hospedajes', 'fa-bed', 16, 0],
    ['Barberías y peluquerías', 'barberias-peluquerias', 'fa-scissors', 17, 1],
    ['Spa y belleza', 'spa-belleza', 'fa-spa', 18, 0],
    ['Gimnasios', 'gimnasios', 'fa-dumbbell', 19, 1],
    ['Talleres mecánicos', 'talleres-mecanicos', 'fa-wrench', 20, 1],
    ['Lavanderías', 'lavanderias', 'fa-soap', 21, 0],
    ['Transporte y taxis', 'transporte-taxis', 'fa-taxi', 22, 1],
    ['Gasolineras', 'gasolineras', 'fa-gas-pump', 23, 0],
    ['Inmobiliarias', 'inmobiliarias', 'fa-building', 24, 0],
    ['Colegios e institutos', 'colegios-institutos', 'fa-school', 25, 1],
    ['Abogados y notarías', 'abogados-notarias', 'fa-scale-balanced', 26, 0],
    ['Contabilidad y asesoría', 'contabilidad-asesoria', 'fa-calculator', 27, 0],
    ['Tecnología y celulares', 'tecnologia-celulares', 'fa-mobile-screen', 28, 1],
    ['Mueblerías', 'mueblerias', 'fa-couch', 29, 0],
    ['Ropa y calzado', 'ropa-calzado', 'fa-shirt', 30, 1],
];

$colPortada = (int) $pdo->query(
    "SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME = 'directorio_rubro'
       AND COLUMN_NAME = 'mostrar_portada'"
)->fetchColumn();

$upsertSql = $colPortada > 0
    ? 'INSERT INTO directorio_rubro (nombre, slug, icono, orden, estado, mostrar_portada)
       VALUES (?, ?, ?, ?, \'activo\', ?)
       ON DUPLICATE KEY UPDATE
         nombre = VALUES(nombre),
         icono = VALUES(icono),
         orden = VALUES(orden),
         estado = \'activo\',
         mostrar_portada = VALUES(mostrar_portada)'
    : 'INSERT INTO directorio_rubro (nombre, slug, icono, orden, estado)
       VALUES (?, ?, ?, ?, \'activo\')
       ON DUPLICATE KEY UPDATE
         nombre = VALUES(nombre),
         icono = VALUES(icono),
         orden = VALUES(orden),
         estado = \'activo\'';

$stUpsert = $pdo->prepare($upsertSql);

$insertados = 0;
$actualizados = 0;

foreach ($rubros as $rubro) {
    [$nombre, $slug, $icono, $orden, $portada] = $rubro;
    $params = $colPortada > 0
        ? [$nombre, $slug, $icono, $orden, $portada]
        : [$nombre, $slug, $icono, $orden];
    $stUpsert->execute($params);
    $aff = $stUpsert->rowCount();
    if ($aff === 1) {
        $insertados++;
    } elseif ($aff === 2) {
        $actualizados++;
    }
}

/** @var array<string, list<string>> */
$remapAfiliados = [
    'ferreterias' => ['ferreteria-jireh'],
    'pollerias-chifas' => ['polleria-el-rico-sabor'],
    'ropa-calzado' => ['ternurita'],
    'farmacias' => ['platanitos'],
];

$stRubroId = $pdo->prepare('SELECT id_rubro FROM directorio_rubro WHERE slug = ? LIMIT 1');
$stAfiliado = $pdo->prepare('UPDATE directorio_afiliados SET id_rubro = ? WHERE slug = ?');

$remapCount = 0;
foreach ($remapAfiliados as $rubroSlug => $afiliadoSlugs) {
    $stRubroId->execute([$rubroSlug]);
    $idRubro = (int) $stRubroId->fetchColumn();
    if ($idRubro <= 0) {
        continue;
    }
    foreach ($afiliadoSlugs as $afSlug) {
        $stAfiliado->execute([$idRubro, $afSlug]);
        $remapCount += (int) $stAfiliado->rowCount();
    }
}

$slugsActivos = array_column($rubros, 1);
$placeholders = implode(',', array_fill(0, count($slugsActivos), '?'));
$legacySql = $colPortada > 0
    ? "UPDATE directorio_rubro
       SET estado = 'inactivo', mostrar_portada = 0
       WHERE slug NOT IN ($placeholders)
         AND estado = 'activo'
         AND NOT EXISTS (
           SELECT 1 FROM directorio_afiliados a WHERE a.id_rubro = directorio_rubro.id_rubro
         )"
    : "UPDATE directorio_rubro
       SET estado = 'inactivo'
       WHERE slug NOT IN ($placeholders)
         AND estado = 'activo'
         AND NOT EXISTS (
           SELECT 1 FROM directorio_afiliados a WHERE a.id_rubro = directorio_rubro.id_rubro
         )";
$stLegacy = $pdo->prepare($legacySql);
$stLegacy->execute($slugsActivos);
$legacyInactivos = (int) $stLegacy->rowCount();

cache_delete('directorio_rubros:v1');
cache_delete('directorio_rubros:v2');

$totalActivos = (int) $pdo->query("SELECT COUNT(*) FROM directorio_rubro WHERE estado = 'activo'")->fetchColumn();

echo "Rubros principales aplicados.\n";
echo "Insertados: {$insertados}\n";
echo "Actualizados: {$actualizados}\n";
echo "Afiliados reasignados: {$remapCount}\n";
echo "Rubros antiguos sin uso desactivados: {$legacyInactivos}\n";
echo "Total rubros activos: {$totalActivos}\n";
