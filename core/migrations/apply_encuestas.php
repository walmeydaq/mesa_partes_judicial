<?php
declare(strict_types=1);

/**
 * Migración idempotente: Encuestas (público + portal).
 * Uso: php core/migrations/apply_encuestas.php
 */

require __DIR__ . '/../db.php';

$pdo->exec('SET NAMES utf8mb4');
date_default_timezone_set('America/Lima');

function enc_table_exists(PDO $pdo, string $table): bool
{
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?'
    );
    $st->execute([$table]);
    return (int) $st->fetchColumn() > 0;
}

try {
    $tables = [
        'encuesta' => "CREATE TABLE IF NOT EXISTS `encuesta` (
  `id_encuesta` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ambito` enum('publico','portal') NOT NULL DEFAULT 'publico',
  `titulo` varchar(200) NOT NULL,
  `slug` varchar(220) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `estado` enum('borrador','activa','cerrada') NOT NULL DEFAULT 'borrador',
  `exige_login` tinyint(1) NOT NULL DEFAULT 1,
  `mostrar_resultados` tinyint(1) NOT NULL DEFAULT 0,
  `fecha_inicio` datetime DEFAULT NULL,
  `fecha_fin` datetime DEFAULT NULL,
  `fecha_creacion` datetime NOT NULL DEFAULT current_timestamp(),
  `fecha_actualizacion` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_encuesta`),
  UNIQUE KEY `uq_encuesta_slug` (`slug`),
  KEY `idx_encuesta_ambito_estado` (`ambito`,`estado`),
  KEY `idx_encuesta_fechas` (`fecha_inicio`,`fecha_fin`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",
        'encuesta_pregunta' => "CREATE TABLE IF NOT EXISTS `encuesta_pregunta` (
  `id_pregunta` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_encuesta` int(11) UNSIGNED NOT NULL,
  `tipo` enum('opcion_unica','opcion_multiple','escala','texto_corto','texto_largo','si_no') NOT NULL,
  `enunciado` varchar(500) NOT NULL,
  `orden` int(11) NOT NULL DEFAULT 0,
  `obligatoria` tinyint(1) NOT NULL DEFAULT 1,
  `meta` json DEFAULT NULL,
  PRIMARY KEY (`id_pregunta`),
  KEY `idx_encuesta_pregunta_encuesta` (`id_encuesta`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",
        'encuesta_opcion' => "CREATE TABLE IF NOT EXISTS `encuesta_opcion` (
  `id_opcion` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_pregunta` int(11) UNSIGNED NOT NULL,
  `texto` varchar(300) NOT NULL,
  `orden` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id_opcion`),
  KEY `idx_encuesta_opcion_pregunta` (`id_pregunta`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",
        'encuesta_respuesta' => "CREATE TABLE IF NOT EXISTS `encuesta_respuesta` (
  `id_respuesta` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_encuesta` int(11) UNSIGNED NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `ip` varchar(45) NOT NULL DEFAULT '',
  `fecha_envio` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_respuesta`),
  UNIQUE KEY `uq_encuesta_respuesta_usuario` (`id_encuesta`,`id_usuario`),
  KEY `idx_encuesta_respuesta_encuesta` (`id_encuesta`),
  KEY `idx_encuesta_respuesta_usuario` (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",
        'encuesta_respuesta_item' => "CREATE TABLE IF NOT EXISTS `encuesta_respuesta_item` (
  `id_item` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_respuesta` int(11) UNSIGNED NOT NULL,
  `id_pregunta` int(11) UNSIGNED NOT NULL,
  `id_opcion` int(11) UNSIGNED DEFAULT NULL,
  `valor_texto` text DEFAULT NULL,
  `valor_numero` decimal(10,2) DEFAULT NULL,
  PRIMARY KEY (`id_item`),
  KEY `idx_encuesta_item_respuesta` (`id_respuesta`),
  KEY `idx_encuesta_item_pregunta` (`id_pregunta`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",
    ];

    foreach ($tables as $name => $ddl) {
        if (!enc_table_exists($pdo, $name)) {
            $pdo->exec($ddl);
            echo "Tabla {$name} creada.\n";
        } else {
            echo "Tabla {$name} ya existe.\n";
        }
    }

    $st = $pdo->prepare('SELECT COUNT(*) FROM menus_admin WHERE current_page = ?');
    $st->execute(['encuestas']);
    if ((int) $st->fetchColumn() === 0) {
        $pdo->exec(
            "INSERT INTO `menus_admin` (`nombre`, `url`, `current_page`, `icono`, `orden`, `estado`) VALUES
            ('Encuestas', '../encuestas/encuestas.php', 'encuestas', 'fas fa-poll', 38, 'activo')"
        );
        echo "Menú admin agregado.\n";
    } else {
        echo "Menú admin ya existe.\n";
    }

    $pdo->exec(
        "INSERT IGNORE INTO `usuario_menus_admin` (`id_usuario`, `id_menu`, `puede_ver`, `puede_editar`)
         SELECT u.id_usuario, m.id_menu, 1, 1
           FROM `usuario` u
           JOIN `menus_admin` m ON m.current_page = 'encuestas' AND m.estado = 'activo'
          WHERE u.rol = 'admin'"
    );

    echo "OK encuestas.\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'Error: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
