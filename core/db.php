<?php
declare(strict_types=1);

require_once __DIR__ . '/timezone.php';
require_once __DIR__ . '/env_load.php';

chincha_env_load();

$DB_HOST = (string) (chincha_env('DB_HOST') ?? '');
$DB_NAME = (string) (chincha_env('DB_NAME') ?? '');
$DB_USER = (string) (chincha_env('DB_USER') ?? '');
$DB_PASS = (string) (chincha_env('DB_PASS') ?? '');

if ($DB_HOST === '' || $DB_NAME === '' || $DB_USER === '') {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'ok' => false,
        'error' => 'Configuración de base de datos incompleta. Defina DB_* en el archivo de secretos fuera del webroot (ver core/sisprocu.env.example).',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$dsn = "mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4";
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::MYSQL_ATTR_INIT_COMMAND => 'SET NAMES utf8mb4',
];

try {
    $pdo = new PDO($dsn, $DB_USER, $DB_PASS, $options);
    // America/Lima = UTC-05:00 (Perú sin DST); alineado con APP_TIMEZONE en timezone.php
    $pdo->exec("SET time_zone = '-05:00'");
} catch (PDOException $e) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => false, 'error' => 'No se pudo establecer la conexión con la base de datos'], JSON_UNESCAPED_UNICODE);
    exit;
}
