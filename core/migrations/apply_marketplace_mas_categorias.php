<?php
declare(strict_types=1);

/**
 * Semilla ampliada de categorías marketplace (idempotente por slug).
 * SQL: core/migrations/2026_07_20_marketplace_mas_categorias.sql
 */

require __DIR__ . '/../db.php';

date_default_timezone_set('America/Lima');
$pdo->exec('SET NAMES utf8mb4');

function mp_mas_cat_table_exists(PDO $pdo, string $table): bool
{
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.tables
         WHERE table_schema = DATABASE() AND table_name = ?'
    );
    $st->execute([$table]);

    return (int) $st->fetchColumn() > 0;
}

$cats = [
    ['Electrónica', 'electronica', 'fa-mobile-screen', 1],
    ['Celulares y tablets', 'celulares-tablets', 'fa-mobile', 2],
    ['Computadoras', 'computadoras', 'fa-laptop', 3],
    ['Electrodomésticos', 'electrodomesticos', 'fa-blender', 4],
    ['Hogar', 'hogar', 'fa-couch', 5],
    ['Muebles', 'muebles', 'fa-chair', 6],
    ['Ropa y accesorios', 'ropa-accesorios', 'fa-shirt', 7],
    ['Belleza y salud', 'belleza-salud', 'fa-spa', 8],
    ['Bebés y niños', 'bebes-ninos', 'fa-baby', 9],
    ['Deportes y fitness', 'deportes-fitness', 'fa-football', 10],
    ['Juguetes y hobbies', 'juguetes-hobbies', 'fa-puzzle-piece', 11],
    ['Libros y útiles', 'libros-utiles', 'fa-book', 12],
    ['Mascotas', 'mascotas', 'fa-paw', 13],
    ['Herramientas', 'herramientas', 'fa-screwdriver-wrench', 14],
    ['Agro y jardín', 'agro-jardin', 'fa-seedling', 15],
    ['Alimentos y bebidas', 'alimentos-bebidas', 'fa-utensils', 16],
    ['Vehículos', 'vehiculos', 'fa-car', 17],
    ['Repuestos y accesorios auto', 'repuestos-auto', 'fa-gears', 18],
    ['Inmuebles', 'inmuebles', 'fa-house', 19],
    ['Servicios', 'servicios', 'fa-handshake', 20],
    ['Instrumentos musicales', 'instrumentos-musicales', 'fa-guitar', 21],
    ['Otros', 'otros', 'fa-box', 99],
];

try {
    if (!mp_mas_cat_table_exists($pdo, 'marketplace_categoria')) {
        echo "Tabla marketplace_categoria no existe; ejecuta apply_marketplace.php primero.\n";
        exit(1);
    }

    $st = $pdo->prepare(
        "INSERT INTO marketplace_categoria (nombre, slug, icono, orden, estado)
         VALUES (?, ?, ?, ?, 'activo')
         ON DUPLICATE KEY UPDATE
           nombre = VALUES(nombre),
           icono = VALUES(icono),
           orden = VALUES(orden),
           estado = 'activo'"
    );

    foreach ($cats as $c) {
        $st->execute($c);
    }

    echo 'Categorías marketplace actualizadas: ' . count($cats) . ".\n";
    echo "OK marketplace más categorías.\n";
} catch (Throwable $e) {
    error_log('apply_marketplace_mas_categorias: ' . $e->getMessage());
    fwrite(STDERR, 'Error: ' . $e->getMessage() . "\n");
    exit(1);
}
