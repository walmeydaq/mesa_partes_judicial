<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../includes/security_helper.php';
require_once __DIR__ . '/../includes/alerta_ciudadana_helper.php';
require_once __DIR__ . '/../includes/rate_limiter.php';
require_once __DIR__ . '/../includes/client_ip.php';

security_session_start();

if (empty($_SESSION['usuario']['id']) && empty($_SESSION['usuario']['id_usuario'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Debe iniciar sesión para reportar una alerta.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Método no permitido']);
    exit;
}

if (!security_csrf_validate($_POST['csrf_token'] ?? '')) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Token CSRF inválido']);
    exit;
}

$idUsuario = (int) ($_SESSION['usuario']['id'] ?? $_SESSION['usuario']['id_usuario'] ?? 0);
if ($idUsuario <= 0) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Debe iniciar sesión para reportar una alerta.']);
    exit;
}

$rl = rate_limit_hit('alerta_ciudadana_solicitud', client_ip(), 5, 3600);
if ($rl['blocked']) {
    http_response_code(429);
    echo json_encode(['ok' => false, 'error' => 'Demasiadas solicitudes. Intente más tarde.']);
    exit;
}

$tipo = trim((string) ($_POST['tipo'] ?? ''));
$descripcion = trim((string) ($_POST['descripcion'] ?? ''));

if (!alerta_ciudadana_tipo_es_valido($tipo, $pdo)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Tipo de alerta no válido']);
    exit;
}

if ($descripcion === '' || mb_strlen($descripcion) > 500) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'La descripción es obligatoria (máx. 500 caracteres)']);
    exit;
}

$lat = alerta_ciudadana_parse_coord($_POST['latitud'] ?? null);
$lng = alerta_ciudadana_parse_coord($_POST['longitud'] ?? null);
if (!alerta_ciudadana_coords_validas($lat, $lng)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Ubicación en mapa no válida. Mueva el mapa para marcar el punto.']);
    exit;
}

$archivos = alerta_ciudadana_files_desde_request('foto_imagen');
if ($archivos === []) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Debe subir al menos una foto de evidencia']);
    exit;
}
if (count($archivos) > 3) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Puede subir como máximo 3 fotos']);
    exit;
}

$urlsSubidas = [];
foreach ($archivos as $archivo) {
    if (($archivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Error al subir una de las fotos']);
        exit;
    }
    $resImg = alerta_ciudadana_subir_imagen($archivo);
    if (!$resImg['ok'] || empty($resImg['db_url'])) {
        foreach ($urlsSubidas as $url) {
            if (alerta_ciudadana_imagen_path_valida($url)) {
                $full = __DIR__ . '/../' . str_replace('/', DIRECTORY_SEPARATOR, $url);
                if (is_file($full)) {
                    @unlink($full);
                }
            }
        }
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => $resImg['msg'] ?? 'No se pudo procesar una de las imágenes']);
        exit;
    }
    $urlsSubidas[] = (string) $resImg['db_url'];
}

$direccion = trim((string) ($_POST['direccion_referencia'] ?? '')) ?: null;
$esAnonimo = alerta_ciudadana_parse_anonimo($_POST['es_anonimo'] ?? 0);

try {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare(
        'INSERT INTO alerta_ciudadana
         (id_usuario, tipo, descripcion, latitud, longitud, direccion_referencia, url_imagen, es_anonimo, estado)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, \'pendiente\')'
    );
    $stmt->execute([
        $idUsuario,
        $tipo,
        $descripcion,
        $lat,
        $lng,
        $direccion,
        $urlsSubidas[0],
        $esAnonimo,
    ]);
    $idAlerta = (int) $pdo->lastInsertId();
    alerta_ciudadana_guardar_imagenes($pdo, $idAlerta, $urlsSubidas);
    alerta_ciudadana_asignar_slug($pdo, $idAlerta, $tipo, $descripcion);
    $pdo->commit();
    echo json_encode(['ok' => true, 'msg' => 'Alerta enviada. Será revisada antes de publicarse en el mapa.']);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('alerta_ciudadana_solicitud: ' . $e->getMessage());
    foreach ($urlsSubidas as $url) {
        if (alerta_ciudadana_imagen_path_valida($url)) {
            $full = __DIR__ . '/../' . str_replace('/', DIRECTORY_SEPARATOR, $url);
            if (is_file($full)) {
                @unlink($full);
            }
        }
    }
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'No se pudo enviar la alerta']);
}
