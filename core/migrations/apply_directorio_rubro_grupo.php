<?php
declare(strict_types=1);

/**
 * Grupos de rubros + asignación inicial de rubros existentes.
 * Idempotente.
 */

require __DIR__ . '/../db.php';
require_once __DIR__ . '/../../includes/cache_helper.php';

$pdo->exec('SET NAMES utf8mb4');

$tableExists = (int) $pdo->query(
    "SELECT COUNT(*) FROM information_schema.TABLES
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'directorio_rubro_grupo'"
)->fetchColumn();

if ($tableExists === 0) {
    $pdo->exec(
        "CREATE TABLE `directorio_rubro_grupo` (
          `id_grupo` int(11) NOT NULL AUTO_INCREMENT,
          `nombre` varchar(80) NOT NULL,
          `slug` varchar(80) NOT NULL,
          `icono` varchar(60) NOT NULL DEFAULT 'fa-layer-group',
          `orden` int(11) NOT NULL DEFAULT 0,
          `estado` enum('activo','inactivo') NOT NULL DEFAULT 'activo',
          `mostrar_portada` tinyint(1) NOT NULL DEFAULT 1 COMMENT '1 = chip en portada',
          PRIMARY KEY (`id_grupo`),
          UNIQUE KEY `uq_grupo_slug` (`slug`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"
    );
    echo "Tabla directorio_rubro_grupo creada.\n";
} else {
    echo "Tabla directorio_rubro_grupo ya existe.\n";
}

$colGrupo = (int) $pdo->query(
    "SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME = 'directorio_rubro'
       AND COLUMN_NAME = 'id_grupo'"
)->fetchColumn();

if ($colGrupo === 0) {
    $pdo->exec(
        "ALTER TABLE `directorio_rubro`
         ADD COLUMN `id_grupo` int(11) DEFAULT NULL AFTER `id_rubro`,
         ADD KEY `idx_rubro_grupo` (`id_grupo`)"
    );
    echo "Columna directorio_rubro.id_grupo agregada.\n";
} else {
    echo "Columna directorio_rubro.id_grupo ya existe.\n";
}

$grupos = [
    ['Comidas', 'comidas', 'fa-utensils', 1, 1],
    ['Alojamiento', 'alojamiento', 'fa-house', 2, 1],
    ['Diversión', 'diversion', 'fa-masks-theater', 3, 1],
    ['Movilidad', 'movilidad', 'fa-car', 4, 1],
    ['Salud', 'salud', 'fa-truck-medical', 5, 1],
    ['Compras', 'compras', 'fa-cart-shopping', 6, 1],
    ['Servicios', 'servicios', 'fa-user-gear', 7, 1],
    ['Otros', 'otros', 'fa-layer-group', 8, 0],
];

$stGrupo = $pdo->prepare(
    'INSERT INTO directorio_rubro_grupo (nombre, slug, icono, orden, estado, mostrar_portada)
     VALUES (?, ?, ?, ?, \'activo\', ?)
     ON DUPLICATE KEY UPDATE
       nombre = VALUES(nombre),
       icono = VALUES(icono),
       orden = VALUES(orden),
       estado = \'activo\',
       mostrar_portada = VALUES(mostrar_portada)'
);

foreach ($grupos as $g) {
    $stGrupo->execute($g);
}

/** @var array<string, string> */
$mapRubros = [
    'comidas' => 'restaurantes,pollerias-chifas,cafeterias,pizzerias,panaderias-pastelerias',
    'compras' => 'bodegas-minimarkets,supermercados,ferreterias,tecnologia-celulares,mueblerias,ropa-calzado',
    'salud' => 'farmacias,clinicas-consultorios,laboratorios-clinicos,odontologia,opticas,veterinarias,gimnasios',
    'alojamiento' => 'hoteles-hostales,hospedajes',
    'movilidad' => 'transporte-taxis,gasolineras,talleres-mecanicos',
    'servicios' => 'barberias-peluquerias,spa-belleza,lavanderias,inmobiliarias,colegios-institutos,abogados-notarias,contabilidad-asesoria',
];

$stGrupoId = $pdo->prepare('SELECT id_grupo FROM directorio_rubro_grupo WHERE slug = ? LIMIT 1');
$stRubro = $pdo->prepare('UPDATE directorio_rubro SET id_grupo = ?, mostrar_portada = 0 WHERE slug = ?');

$asignados = 0;
foreach ($mapRubros as $grupoSlug => $rubrosCsv) {
    $stGrupoId->execute([$grupoSlug]);
    $idGrupo = (int) $stGrupoId->fetchColumn();
    if ($idGrupo <= 0) {
        continue;
    }
    foreach (explode(',', $rubrosCsv) as $rubroSlug) {
        $rubroSlug = trim($rubroSlug);
        if ($rubroSlug === '') {
            continue;
        }
        $stRubro->execute([$idGrupo, $rubroSlug]);
        $asignados += (int) $stRubro->rowCount();
    }
}

$stGrupoId->execute(['diversion']);
$idGrupoDiversion = (int) $stGrupoId->fetchColumn();
if ($idGrupoDiversion > 0) {
    $pdo->prepare('UPDATE directorio_rubro SET id_grupo = ?, mostrar_portada = 0 WHERE slug = ?')
        ->execute([$idGrupoDiversion, 'diversion']);
}

// Rubros sin grupo -> Otros
$stOtros = $pdo->prepare('SELECT id_grupo FROM directorio_rubro_grupo WHERE slug = ? LIMIT 1');
$stOtros->execute(['otros']);
$idOtros = (int) $stOtros->fetchColumn();
if ($idOtros > 0) {
    $pdo->prepare(
        'UPDATE directorio_rubro SET id_grupo = ?, mostrar_portada = 0 WHERE id_grupo IS NULL AND estado = \'activo\''
    )->execute([$idOtros]);
}

$pdo->exec('UPDATE directorio_rubro SET mostrar_portada = 0 WHERE mostrar_portada = 1');

cache_invalidate_rubros();
if (function_exists('cache_delete')) {
    cache_delete('directorio_grupos_rubros:v1');
    cache_delete('directorio_grupos_rubros:v2');
    cache_delete('directorio_grupos_rubros:portada:v1');
}

$totalGrupos = (int) $pdo->query("SELECT COUNT(*) FROM directorio_rubro_grupo WHERE estado = 'activo'")->fetchColumn();
$sinGrupo = (int) $pdo->query('SELECT COUNT(*) FROM directorio_rubro WHERE id_grupo IS NULL AND estado = \'activo\'')->fetchColumn();

echo "Rubros asignados a grupos: {$asignados}\n";
echo "Grupos activos: {$totalGrupos}\n";
echo "Rubros activos sin grupo: {$sinGrupo}\n";
echo "Migración directorio_rubro_grupo completada.\n";
