<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';

date_default_timezone_set('America/Lima');
$pdo->exec('SET NAMES utf8mb4');

function mp_table_exists(PDO $pdo, string $table): bool
{
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.tables
         WHERE table_schema = DATABASE() AND table_name = ?'
    );
    $st->execute([$table]);

    return (int) $st->fetchColumn() > 0;
}

function mp_column_exists(PDO $pdo, string $table, string $column): bool
{
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
    );
    $st->execute([$table, $column]);

    return (int) $st->fetchColumn() > 0;
}

try {
    if (!mp_table_exists($pdo, 'marketplace_categoria')) {
        $pdo->exec(
            "CREATE TABLE `marketplace_categoria` (
              `id_categoria` INT UNSIGNED NOT NULL AUTO_INCREMENT,
              `nombre` VARCHAR(120) NOT NULL,
              `slug` VARCHAR(140) NOT NULL,
              `icono` VARCHAR(64) NOT NULL DEFAULT 'fa-tag',
              `orden` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
              `estado` ENUM('activo','inactivo') NOT NULL DEFAULT 'activo',
              `fecha_registro` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id_categoria`),
              UNIQUE KEY `uk_marketplace_categoria_slug` (`slug`),
              KEY `idx_marketplace_categoria_estado` (`estado`, `orden`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
        echo "Tabla marketplace_categoria creada.\n";
    }

    if (!mp_table_exists($pdo, 'marketplace_producto')) {
        $pdo->exec(
            "CREATE TABLE `marketplace_producto` (
              `id_producto` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
              `id_usuario` BIGINT(20) UNSIGNED NOT NULL,
              `id_categoria` INT UNSIGNED NOT NULL,
              `titulo` VARCHAR(200) NOT NULL,
              `slug` VARCHAR(220) NOT NULL,
              `descripcion` TEXT DEFAULT NULL,
              `precio` DECIMAL(10,2) NOT NULL DEFAULT 0,
              `condicion` ENUM('nuevo','usado') NOT NULL DEFAULT 'usado',
              `distrito` VARCHAR(120) DEFAULT NULL,
              `id_distrito` INT UNSIGNED DEFAULT NULL,
              `ubicacion` VARCHAR(255) DEFAULT NULL,
              `whatsapp` VARCHAR(20) DEFAULT NULL,
              `telefono` VARCHAR(20) DEFAULT NULL,
              `estado` ENUM('activo','pausado','suspendido') NOT NULL DEFAULT 'activo',
              `destacado` TINYINT(1) NOT NULL DEFAULT 0,
              `visitas` INT UNSIGNED NOT NULL DEFAULT 0,
              `fecha_registro` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
              `fecha_actualizacion` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
              PRIMARY KEY (`id_producto`),
              UNIQUE KEY `uk_marketplace_producto_slug` (`slug`),
              KEY `idx_marketplace_producto_usuario` (`id_usuario`),
              KEY `idx_marketplace_producto_categoria` (`id_categoria`),
              KEY `idx_marketplace_producto_estado` (`estado`, `destacado`, `fecha_registro`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
        echo "Tabla marketplace_producto creada.\n";
    }

    if (!mp_table_exists($pdo, 'marketplace_producto_imagen')) {
        $pdo->exec(
            "CREATE TABLE `marketplace_producto_imagen` (
              `id_imagen` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
              `id_producto` BIGINT UNSIGNED NOT NULL,
              `url_imagen` VARCHAR(255) NOT NULL,
              `orden` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
              `fecha_registro` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id_imagen`),
              KEY `idx_marketplace_producto_imagen_prod` (`id_producto`, `orden`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
        echo "Tabla marketplace_producto_imagen creada.\n";
    }

    if (mp_table_exists($pdo, 'configuracion')) {
        if (!mp_column_exists($pdo, 'configuracion', 'marketplace_activo')) {
            $pdo->exec('ALTER TABLE `configuracion` ADD COLUMN `marketplace_activo` TINYINT(1) NOT NULL DEFAULT 1');
            echo "Columna marketplace_activo agregada.\n";
        }
        if (!mp_column_exists($pdo, 'configuracion', 'marketplace_max_publicaciones')) {
            $pdo->exec('ALTER TABLE `configuracion` ADD COLUMN `marketplace_max_publicaciones` INT UNSIGNED NOT NULL DEFAULT 20');
            echo "Columna marketplace_max_publicaciones agregada.\n";
        }
    }

    // Categorías semilla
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
    $stCat = $pdo->prepare(
        "INSERT INTO marketplace_categoria (nombre, slug, icono, orden, estado)
         VALUES (?, ?, ?, ?, 'activo')
         ON DUPLICATE KEY UPDATE nombre = VALUES(nombre), icono = VALUES(icono), orden = VALUES(orden), estado = 'activo'"
    );
    foreach ($cats as $c) {
        $stCat->execute($c);
    }
    echo "Categorías semilla OK.\n";

    // Menú admin
    $stMenuAdmin = $pdo->prepare('SELECT COUNT(*) FROM menus_admin WHERE current_page = ?');
    $stMenuAdmin->execute(['marketplace']);
    if ((int) $stMenuAdmin->fetchColumn() === 0) {
        $pdo->exec(
            "INSERT INTO `menus_admin` (`nombre`, `url`, `current_page`, `icono`, `orden`, `estado`)
             VALUES ('Marketplace', '../marketplace/marketplace.php', 'marketplace', 'fas fa-store', 42, 'activo')"
        );
        echo "Menú admin marketplace creado.\n";
    }
    $pdo->exec(
        "INSERT IGNORE INTO `usuario_menus_admin` (`id_usuario`, `id_menu`, `puede_ver`, `puede_editar`)
         SELECT u.id_usuario, m.id_menu, 1, 1
           FROM `usuario` u
           JOIN `menus_admin` m ON m.current_page = 'marketplace' AND m.estado = 'activo'
          WHERE u.rol = 'admin' AND u.estado = 'activo'"
    );

    // Menú portal
    if (mp_table_exists($pdo, 'menus_portal')) {
        $stPortal = $pdo->prepare('SELECT COUNT(*) FROM menus_portal WHERE seccion = ?');
        $stPortal->execute(['marketplace']);
        if ((int) $stPortal->fetchColumn() === 0) {
            $orden = (int) $pdo->query('SELECT COALESCE(MAX(orden), 0) + 1 FROM menus_portal')->fetchColumn();
            $pdo->prepare(
                "INSERT INTO menus_portal (nombre, seccion, url, orden, estado)
                 VALUES ('Marketplace', 'marketplace', '/marketplace', ?, 'activo')"
            )->execute([$orden]);
            echo "Menú portal marketplace creado.\n";
        }
    }

    // Menú cuenta
    if (mp_table_exists($pdo, 'menus_cuenta') && mp_table_exists($pdo, 'menus_cuenta_rol')) {
        $pdo->prepare(
            "INSERT INTO menus_cuenta (slug, nombre, icono, grupo, orden, estado, es_sistema)
             VALUES ('marketplace', 'Marketplace', 'fa-store', 'principal', 7, 'activo', 1)
             ON DUPLICATE KEY UPDATE nombre = VALUES(nombre), icono = VALUES(icono)"
        )->execute();

        $stId = $pdo->prepare('SELECT id_menu FROM menus_cuenta WHERE slug = ? LIMIT 1');
        $stId->execute(['marketplace']);
        $idMenu = (int) $stId->fetchColumn();

        if ($idMenu > 0) {
            $insRol = $pdo->prepare(
                'INSERT INTO menus_cuenta_rol (id_menu, rol, activo)
                 VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE activo = VALUES(activo)'
            );
            foreach (['usuario' => 1, 'afiliado' => 1, 'admin' => 1, 'asociado' => 0, 'repartidor' => 0] as $rol => $activo) {
                $insRol->execute([$idMenu, $rol, $activo]);
            }
        }
        echo "Menú cuenta marketplace OK.\n";

        require_once __DIR__ . '/../../includes/cuenta_menus_helper.php';
        cuenta_menus_invalidar_cache($pdo);
    }

    $imgDir = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'img' . DIRECTORY_SEPARATOR . 'marketplace';
    if (!is_dir($imgDir)) {
        @mkdir($imgDir, 0755, true);
        echo "Directorio img/marketplace creado.\n";
    }

    echo "Marketplace configurado OK.\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'Error: ' . $e->getMessage() . "\n");
    exit(1);
}
