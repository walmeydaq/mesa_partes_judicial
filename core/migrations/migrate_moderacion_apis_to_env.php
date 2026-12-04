<?php
declare(strict_types=1);

/**
 * Migra Perspective / Sightengine desde configuracion → sisprocu.env y limpia columnas BD.
 * Uso: php core/migrations/migrate_moderacion_apis_to_env.php
 */

require_once dirname(__DIR__) . '/env_load.php';
chincha_env_load();
require_once dirname(__DIR__) . '/db.php';

$envFile = getenv('SISPROCU_ENV_FILE') ?: 'C:\\xampp\\sisprocu.env';
if (!is_file($envFile) || !is_writable($envFile)) {
    fwrite(STDERR, "No se puede escribir: {$envFile}\n");
    exit(1);
}

$st = $pdo->query(
    'SELECT pub_api_perspective_key, pub_api_sightengine_user, pub_api_sightengine_secret
     FROM configuracion LIMIT 1'
);
$row = $st->fetch(PDO::FETCH_ASSOC) ?: [];

$perspective = trim((string) ($row['pub_api_perspective_key'] ?? ''));
$seUser = trim((string) ($row['pub_api_sightengine_user'] ?? ''));
$seSecret = trim((string) ($row['pub_api_sightengine_secret'] ?? ''));

$existing = file_get_contents($envFile);
if ($existing === false) {
    fwrite(STDERR, "No se pudo leer env\n");
    exit(1);
}

$toSet = [];
if ($perspective !== '' && !preg_match('/^PERSPECTIVE_API_KEY=/m', $existing)) {
    $toSet['PERSPECTIVE_API_KEY'] = $perspective;
}
if ($seUser !== '' && !preg_match('/^SIGHTENGINE_API_USER=/m', $existing)) {
    $toSet['SIGHTENGINE_API_USER'] = $seUser;
}
if ($seSecret !== '' && !preg_match('/^SIGHTENGINE_API_SECRET=/m', $existing)) {
    $toSet['SIGHTENGINE_API_SECRET'] = $seSecret;
}

$append = '';
foreach ($toSet as $k => $v) {
    $append .= "\n{$k}=" . str_replace(["\r", "\n"], '', $v);
}

if ($append !== '') {
    if (!str_ends_with($existing, "\n")) {
        $append = "\n" . $append;
    }
    if (file_put_contents($envFile, $existing . $append, LOCK_EX) === false) {
        fwrite(STDERR, "Fallo al escribir env\n");
        exit(1);
    }
}

$pdo->exec(
    'UPDATE configuracion SET
        pub_api_perspective_key = NULL,
        pub_api_sightengine_user = NULL,
        pub_api_sightengine_secret = NULL
     LIMIT 1'
);

echo json_encode([
    'ok' => true,
    'env_keys_appended' => array_keys($toSet),
    'bd_cleared' => true,
    'had_perspective' => $perspective !== '',
    'had_sight_user' => $seUser !== '',
    'had_sight_secret' => $seSecret !== '',
], JSON_UNESCAPED_UNICODE) . PHP_EOL;
