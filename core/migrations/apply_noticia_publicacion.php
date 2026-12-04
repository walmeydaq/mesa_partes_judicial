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

$columnExists = static function (PDO $pdo, string $table, string $column): bool {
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
    if (!$tableExists($pdo, 'noticia_categoria')) {
        $pdo->exec(
            "CREATE TABLE `noticia_categoria` (
              `id_categoria` int(11) NOT NULL AUTO_INCREMENT,
              `nombre` varchar(80) NOT NULL,
              `slug` varchar(100) NOT NULL,
              `orden` int(11) NOT NULL DEFAULT 0,
              `estado` enum('activo','inactivo') NOT NULL DEFAULT 'activo',
              PRIMARY KEY (`id_categoria`),
              UNIQUE KEY `uk_noticia_categoria_slug` (`slug`),
              KEY `idx_noticia_categoria_estado_orden` (`estado`, `orden`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
        echo "Tabla noticia_categoria creada.\n";
    } else {
        echo "Tabla noticia_categoria ya existe.\n";
    }

    $seed = [
        ['Deportes', 'deportes', 1],
        ['Política', 'politica', 2],
        ['Cultural', 'cultural', 3],
        ['Economía', 'economia', 4],
        ['Sociedad', 'sociedad', 5],
        ['Tecnología', 'tecnologia', 6],
        ['Opinión', 'opinion', 7],
        ['Local', 'local', 8],
    ];
    $stSeed = $pdo->prepare(
        "INSERT INTO noticia_categoria (nombre, slug, orden, estado)
         SELECT ?, ?, ?, 'activo' FROM DUAL
         WHERE NOT EXISTS (SELECT 1 FROM noticia_categoria WHERE slug = ? LIMIT 1)"
    );
    foreach ($seed as [$nombre, $slug, $orden]) {
        $stSeed->execute([$nombre, $slug, $orden, $slug]);
    }
    echo "Seed noticia_categoria aplicado.\n";

    if (!$tableExists($pdo, 'directorio_publicacion')) {
        throw new RuntimeException('Tabla directorio_publicacion no existe');
    }

    if (!$columnExists($pdo, 'directorio_publicacion', 'tipo_contenido')) {
        $pdo->exec(
            "ALTER TABLE `directorio_publicacion`
             ADD COLUMN `tipo_contenido` enum('social','noticia') NOT NULL DEFAULT 'social'
             AFTER `tipo_autor`"
        );
        echo "Columna tipo_contenido agregada.\n";
    } else {
        echo "Columna tipo_contenido ya existe.\n";
    }

    if (!$columnExists($pdo, 'directorio_publicacion', 'titulo')) {
        $pdo->exec(
            "ALTER TABLE `directorio_publicacion`
             ADD COLUMN `titulo` varchar(200) NULL DEFAULT NULL AFTER `contenido`"
        );
        echo "Columna titulo agregada.\n";
    } else {
        echo "Columna titulo ya existe.\n";
    }

    if (!$columnExists($pdo, 'directorio_publicacion', 'slug')) {
        $pdo->exec(
            "ALTER TABLE `directorio_publicacion`
             ADD COLUMN `slug` varchar(220) NULL DEFAULT NULL AFTER `titulo`"
        );
        echo "Columna slug agregada.\n";
    } else {
        echo "Columna slug ya existe.\n";
    }

    if (!$columnExists($pdo, 'directorio_publicacion', 'id_categoria')) {
        $pdo->exec(
            "ALTER TABLE `directorio_publicacion`
             ADD COLUMN `id_categoria` int(11) NULL DEFAULT NULL AFTER `slug`"
        );
        echo "Columna id_categoria agregada.\n";
    } else {
        echo "Columna id_categoria ya existe.\n";
    }

    if (!$indexExists($pdo, 'directorio_publicacion', 'uk_directorio_publicacion_slug')) {
        $pdo->exec(
            'ALTER TABLE `directorio_publicacion`
             ADD UNIQUE KEY `uk_directorio_publicacion_slug` (`slug`)'
        );
        echo "Índice único slug agregado.\n";
    }

    if (!$indexExists($pdo, 'directorio_publicacion', 'idx_pub_tipo_contenido_estado_fecha')) {
        $pdo->exec(
            'ALTER TABLE `directorio_publicacion`
             ADD KEY `idx_pub_tipo_contenido_estado_fecha` (`tipo_contenido`, `estado`, `fecha_publicacion`)'
        );
        echo "Índice tipo_contenido/estado/fecha agregado.\n";
    }

    // FK opcional si no existe
    $fkExists = (int) $pdo->query(
        "SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = 'directorio_publicacion'
           AND CONSTRAINT_NAME = 'fk_pub_noticia_categoria'
           AND CONSTRAINT_TYPE = 'FOREIGN KEY'"
    )->fetchColumn();
    if ($fkExists === 0 && $columnExists($pdo, 'directorio_publicacion', 'id_categoria')) {
        try {
            $pdo->exec(
                'ALTER TABLE `directorio_publicacion`
                 ADD CONSTRAINT `fk_pub_noticia_categoria`
                 FOREIGN KEY (`id_categoria`) REFERENCES `noticia_categoria` (`id_categoria`)
                 ON DELETE SET NULL ON UPDATE CASCADE'
            );
            echo "FK id_categoria agregada.\n";
        } catch (Throwable $e) {
            echo 'FK id_categoria omitida: ' . $e->getMessage() . "\n";
        }
    }

    // Rol reportero en catálogo
    if ($tableExists($pdo, 'usuario_rol_catalogo')) {
        $stRol = $pdo->prepare(
            "INSERT INTO usuario_rol_catalogo (codigo, nombre, orden, estado, es_sistema)
             SELECT 'reportero', 'Reportero', 7, 'activo', 0 FROM DUAL
             WHERE NOT EXISTS (SELECT 1 FROM usuario_rol_catalogo WHERE codigo = 'reportero' LIMIT 1)"
        );
        $stRol->execute();
        echo "Rol reportero asegurado en catálogo.\n";
    }

    // Asignar menú publicaciones_dir a usuarios reportero (si existen)
    if ($tableExists($pdo, 'usuario') && $tableExists($pdo, 'menus_admin') && $tableExists($pdo, 'usuario_menus_admin')) {
        $idMenu = (int) $pdo->query(
            "SELECT id_menu FROM menus_admin WHERE current_page = 'publicaciones_dir' LIMIT 1"
        )->fetchColumn();
        if ($idMenu > 0) {
            $stUsers = $pdo->query("SELECT id_usuario FROM usuario WHERE rol = 'reportero'");
            $stIns = $pdo->prepare(
                'INSERT INTO usuario_menus_admin (id_usuario, id_menu, puede_ver, puede_editar)
                 SELECT ?, ?, 1, 1 FROM DUAL
                 WHERE NOT EXISTS (
                   SELECT 1 FROM usuario_menus_admin WHERE id_usuario = ? AND id_menu = ? LIMIT 1
                 )'
            );
            $count = 0;
            while ($uid = $stUsers->fetchColumn()) {
                $uid = (int) $uid;
                $stIns->execute([$uid, $idMenu, $uid, $idMenu]);
                $count++;
            }
            echo "Menú publicaciones_dir asignado a {$count} reportero(s).\n";
        }
    }

    echo "Migración noticia_publicacion completada.\n";
} catch (Throwable $e) {
    error_log('apply_noticia_publicacion: ' . $e->getMessage());
    http_response_code(500);
    echo 'Error: ' . $e->getMessage() . "\n";
    exit(1);
}
