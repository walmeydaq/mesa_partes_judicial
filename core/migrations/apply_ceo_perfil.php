<?php
declare(strict_types=1);

/**
 * Tabla ceo_perfil: textos del hero de /ceo.
 * Idempotente.
 */
require __DIR__ . '/../db.php';
date_default_timezone_set('America/Lima');

$pdo->exec('SET NAMES utf8mb4');

function ceo_migration_table_exists(PDO $pdo, string $table): bool
{
    $st = $pdo->prepare(
        'SELECT 1 FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? LIMIT 1'
    );
    $st->execute([$table]);
    return (bool) $st->fetchColumn();
}

if (!ceo_migration_table_exists($pdo, 'ceo_perfil')) {
    $pdo->exec(
        "CREATE TABLE `ceo_perfil` (
          `id` TINYINT UNSIGNED NOT NULL DEFAULT 1,
          `nombre` VARCHAR(80) NOT NULL DEFAULT 'Walter Almeyda',
          `lead` VARCHAR(400) NOT NULL DEFAULT '',
          `lead_destacado` VARCHAR(160) NOT NULL DEFAULT '',
          `intro` TEXT NOT NULL,
          `intro_destacado` VARCHAR(200) NOT NULL DEFAULT '',
          `chip1` VARCHAR(120) NOT NULL DEFAULT '',
          `chip2` VARCHAR(120) NOT NULL DEFAULT '',
          `chip3` VARCHAR(120) NOT NULL DEFAULT '',
          `fecha_actualizacion` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
    echo "Tabla ceo_perfil creada.\n";
} else {
    echo "Tabla ceo_perfil ya existe.\n";
}

$st = $pdo->query('SELECT COUNT(*) FROM ceo_perfil WHERE id = 1');
$tiene = (int) $st->fetchColumn() > 0;

$seed = [
    'nombre' => 'Walter Almeyda',
    'lead' => 'Soy chinchano de corazón. Programador de aplicaciones web y móviles.',
    'lead_destacado' => 'Programador de aplicaciones web y móviles',
    'intro' => 'Impulso {titulo_web} porque amo Chincha y creo que el talento local puede construir herramientas de primer nivel. Mi meta es clara: que Chincha sea la primera ciudad tecnológica del país, con un portal hecho aquí, para la gente de aquí.',
    'intro_destacado' => 'primera ciudad tecnológica del país',
    'chip1' => 'Programador de aplicaciones web y móviles',
    'chip2' => 'SISMYPE · soporte de sistemas',
    'chip3' => 'Soporte para más de 500 empresas',
];

// Si hay JSON antiguo, migrar solo campos del hero.
$jsonPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'ceo_contenido.json';
if (is_file($jsonPath)) {
    $raw = @file_get_contents($jsonPath);
    $data = is_string($raw) ? json_decode($raw, true) : null;
    if (is_array($data)) {
        foreach (['nombre', 'lead', 'lead_destacado', 'intro'] as $k) {
            if (isset($data[$k]) && trim((string) $data[$k]) !== '') {
                $seed[$k] = trim((string) $data[$k]);
            }
        }
        if (!empty($data['chips']) && is_array($data['chips'])) {
            for ($i = 0; $i < 3; $i++) {
                $t = trim((string) ($data['chips'][$i]['texto'] ?? ''));
                if ($t !== '') {
                    $seed['chip' . ($i + 1)] = $t;
                }
            }
        }
        echo "Datos leídos desde ceo_contenido.json.\n";
    }
}

if (!$tiene) {
    $ins = $pdo->prepare(
        'INSERT INTO ceo_perfil
          (id, nombre, lead, lead_destacado, intro, intro_destacado, chip1, chip2, chip3, fecha_actualizacion)
         VALUES
          (1, :nombre, :lead, :lead_destacado, :intro, :intro_destacado, :chip1, :chip2, :chip3, NOW())'
    );
    $ins->execute([
        ':nombre' => $seed['nombre'],
        ':lead' => $seed['lead'],
        ':lead_destacado' => $seed['lead_destacado'],
        ':intro' => $seed['intro'],
        ':intro_destacado' => $seed['intro_destacado'],
        ':chip1' => $seed['chip1'],
        ':chip2' => $seed['chip2'],
        ':chip3' => $seed['chip3'],
    ]);
    echo "Fila inicial ceo_perfil insertada.\n";
} else {
    echo "Fila id=1 ya existe; no se sobrescribe.\n";
}

echo "OK apply_ceo_perfil.\n";
