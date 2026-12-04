<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';

$pdo->exec('SET NAMES utf8mb4');

$colExists = static function (PDO $pdo, string $table, string $column): bool {
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
    );
    $st->execute([$table, $column]);
    return (int) $st->fetchColumn() > 0;
};

$tableExists = static function (PDO $pdo, string $table): bool {
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?'
    );
    $st->execute([$table]);
    return (int) $st->fetchColumn() > 0;
};

if (!$colExists($pdo, 'directorio_publicacion', 'motivo_moderacion')) {
    $pdo->exec(
        'ALTER TABLE `directorio_publicacion`
         ADD COLUMN `motivo_moderacion` varchar(255) DEFAULT NULL AFTER `estado`,
         ADD COLUMN `moderacion_detalle` text DEFAULT NULL AFTER `motivo_moderacion`,
         ADD COLUMN `reportes_count` int(10) UNSIGNED NOT NULL DEFAULT 0 AFTER `moderacion_detalle`'
    );
    echo "Columnas moderación en directorio_publicacion agregadas.\n";
} else {
    echo "Columnas moderación ya existen.\n";
}

if (!$tableExists($pdo, 'directorio_publicacion_reporte')) {
    $pdo->exec(
        "CREATE TABLE `directorio_publicacion_reporte` (
          `id_reporte` int(11) NOT NULL AUTO_INCREMENT,
          `id_publicacion` int(11) NOT NULL,
          `id_usuario` bigint(20) UNSIGNED NOT NULL,
          `motivo` enum('spam','contenido_inapropiado','odio','desinformacion','otro') NOT NULL DEFAULT 'contenido_inapropiado',
          `comentario` varchar(500) DEFAULT NULL,
          `estado` enum('pendiente','revisado') NOT NULL DEFAULT 'pendiente',
          `fecha_reporte` datetime NOT NULL DEFAULT current_timestamp(),
          PRIMARY KEY (`id_reporte`),
          UNIQUE KEY `uq_pub_reporte_usuario` (`id_publicacion`,`id_usuario`),
          KEY `idx_pub_reporte_publicacion` (`id_publicacion`),
          KEY `idx_pub_reporte_estado` (`estado`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"
    );
    echo "Tabla directorio_publicacion_reporte creada.\n";
} else {
    echo "Tabla directorio_publicacion_reporte ya existe.\n";
}

if (!$tableExists($pdo, 'directorio_publicacion_palabra')) {
    $pdo->exec(
        "CREATE TABLE `directorio_publicacion_palabra` (
          `id_palabra` int(11) NOT NULL AUTO_INCREMENT,
          `termino` varchar(100) NOT NULL,
          `estado` enum('activo','inactivo') NOT NULL DEFAULT 'activo',
          PRIMARY KEY (`id_palabra`),
          UNIQUE KEY `uq_pub_palabra_termino` (`termino`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"
    );
    echo "Tabla directorio_publicacion_palabra creada.\n";
} else {
    echo "Tabla directorio_publicacion_palabra ya existe.\n";
}

$configCols = [
    'pub_premoderacion' => "ADD COLUMN `pub_premoderacion` tinyint(1) NOT NULL DEFAULT 0",
    'pub_filtro_texto' => "ADD COLUMN `pub_filtro_texto` enum('off','local','api','local_y_api') NOT NULL DEFAULT 'local'",
    'pub_filtro_imagen' => "ADD COLUMN `pub_filtro_imagen` enum('off','api') NOT NULL DEFAULT 'off'",
    'pub_reportes_activo' => "ADD COLUMN `pub_reportes_activo` tinyint(1) NOT NULL DEFAULT 1",
    'pub_reportes_umbral_ocultar' => "ADD COLUMN `pub_reportes_umbral_ocultar` int(11) NOT NULL DEFAULT 3",
    'pub_api_perspective_key' => "ADD COLUMN `pub_api_perspective_key` varchar(255) DEFAULT NULL",
    'pub_api_sightengine_user' => "ADD COLUMN `pub_api_sightengine_user` varchar(255) DEFAULT NULL",
    'pub_api_sightengine_secret' => "ADD COLUMN `pub_api_sightengine_secret` varchar(255) DEFAULT NULL",
    'pub_texto_umbral' => "ADD COLUMN `pub_texto_umbral` decimal(3,2) NOT NULL DEFAULT 0.75",
    'pub_api_fallo_pendiente' => "ADD COLUMN `pub_api_fallo_pendiente` tinyint(1) NOT NULL DEFAULT 1",
];

foreach ($configCols as $col => $sql) {
    if (!$colExists($pdo, 'configuracion', $col)) {
        $pdo->exec('ALTER TABLE `configuracion` ' . $sql);
        echo "Columna configuracion.$col agregada.\n";
    }
}

echo json_encode(['ok' => true, 'msg' => 'Migración moderación publicaciones aplicada'], JSON_UNESCAPED_UNICODE) . "\n";
