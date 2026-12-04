<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

require __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../includes/security_helper.php';
require_once __DIR__ . '/../includes/image_upload_helper.php';
require_once __DIR__ . '/../includes/evento_local_helper.php';
require_once __DIR__ . '/../includes/rate_limiter.php';
require_once __DIR__ . '/../includes/client_ip.php';

security_session_start();

if (empty($_SESSION['usuario']['id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Debe iniciar sesión para publicar un evento.']);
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
    echo json_encode(['ok' => false, 'error' => 'Debe iniciar sesión para publicar un evento.']);
    exit;
}

if (!evento_local_puede_publicar($pdo, $idUsuario)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Tu plan no incluye eventos locales o debes ser miembro de la Comunidad.']);
    exit;
}

$rl = rate_limit_hit('evento_local_solicitud', client_ip(), 5, 3600);
if ($rl['blocked']) {
    http_response_code(429);
    echo json_encode(['ok' => false, 'error' => 'Demasiadas solicitudes. Intente más tarde.']);
    exit;
}

$titulo = trim((string) ($_POST['titulo'] ?? ''));
$email = trim((string) ($_POST['contacto_email'] ?? $_SESSION['usuario']['email'] ?? ''));
$fechaInicio = evento_local_normalizar_datetime((string) ($_POST['fecha_inicio'] ?? ''));
$fechaFin = evento_local_normalizar_datetime((string) ($_POST['fecha_fin'] ?? ''));
$fechaEvento = evento_local_normalizar_datetime((string) ($_POST['fecha_evento'] ?? ''));
$idCategoria = (int) ($_POST['id_categoria'] ?? 0);

if ($titulo === '' || $email === '' || $fechaInicio === null || $fechaEvento === null || $idCategoria <= 0) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Complete los campos obligatorios']);
    exit;
}

$stCat = $pdo->prepare("SELECT id_categoria FROM evento_local_categoria WHERE id_categoria = ? AND estado = 'activo' LIMIT 1");
$stCat->execute([$idCategoria]);
if (!$stCat->fetchColumn()) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Tipo de evento no válido']);
    exit;
}

if (empty($_FILES['banner_imagen']['name']) || ($_FILES['banner_imagen']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Debe subir una imagen de banner de cabecera']);
    exit;
}

$resImg = image_upload_procesar($_FILES['banner_imagen'], 'img/eventos_locales', 'evtloc_', 1366);
if (!$resImg['ok'] || empty($resImg['db_url'])) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => $resImg['msg'] ?? 'No se pudo procesar la imagen']);
    exit;
}

$urlBannerPub = null;
if (!empty($_FILES['banner_publicidad']['name']) && (int) ($_FILES['banner_publicidad']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
    $resPub = image_upload_procesar($_FILES['banner_publicidad'], 'img/eventos_locales', 'evtad_', 1366);
    if (!$resPub['ok'] || empty($resPub['db_url'])) {
        if (!empty($resImg['db_url']) && evento_local_imagen_path_valida((string) $resImg['db_url'])) {
            evento_local_eliminar_imagen((string) $resImg['db_url']);
        }
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => $resPub['msg'] ?? 'No se pudo procesar el banner de publicidad']);
        exit;
    }
    $urlBannerPub = (string) $resPub['db_url'];
    if (!evento_local_imagen_path_valida($urlBannerPub)) {
        evento_local_eliminar_imagen($urlBannerPub);
        if (!empty($resImg['db_url'])) {
            evento_local_eliminar_imagen((string) $resImg['db_url']);
        }
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Imagen de publicidad no válida']);
        exit;
    }
}

$lat = evento_local_parse_coord($_POST['latitud'] ?? null);
$lng = evento_local_parse_coord($_POST['longitud'] ?? null);
if ($lat !== null || $lng !== null) {
    if (!evento_local_coords_validas($lat, $lng)) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Ubicación en mapa no válida. Mueva el mapa para marcar el punto.']);
        exit;
    }
} else {
    $lat = null;
    $lng = null;
}

$mostrarMapa = !empty($_POST['mostrar_mapa']) && (string) $_POST['mostrar_mapa'] !== '0';
$permitirComentarios = !empty($_POST['permitir_comentarios']) && (string) $_POST['permitir_comentarios'] !== '0';
$mostrarPublicador = 0;
$rolSesion = strtolower(trim((string) ($_SESSION['usuario']['rol'] ?? '')));
if ($rolSesion === 'admin') {
    $mostrarPublicador = !empty($_POST['mostrar_publicador']) && (string) $_POST['mostrar_publicador'] !== '0' ? 1 : 0;
}

$limpiarImagenesSolicitud = static function () use ($resImg, $urlBannerPub): void {
    if (!empty($resImg['db_url']) && evento_local_imagen_path_valida((string) $resImg['db_url'])) {
        evento_local_eliminar_imagen((string) $resImg['db_url']);
    }
    if ($urlBannerPub !== null && evento_local_imagen_path_valida($urlBannerPub)) {
        evento_local_eliminar_imagen($urlBannerPub);
    }
};

try {
    $stmt = $pdo->prepare(
        'INSERT INTO evento_local_solicitud
         (titulo, descripcion, id_categoria, fecha_inicio, fecha_fin, fecha_evento, lugar, url_imagen, url_banner_publicidad, latitud, longitud, mostrar_mapa, permitir_comentarios, mostrar_publicador, organizador, id_usuario, contacto_email, contacto_telefono, estado)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, \'pendiente\')'
    );
    $stmt->execute([
        $titulo,
        trim((string) ($_POST['descripcion'] ?? '')) ?: null,
        $idCategoria,
        $fechaInicio,
        $fechaFin,
        $fechaEvento,
        trim((string) ($_POST['lugar'] ?? '')) ?: null,
        $resImg['db_url'],
        $urlBannerPub,
        $lat,
        $lng,
        $mostrarMapa ? 1 : 0,
        $permitirComentarios ? 1 : 0,
        $mostrarPublicador,
        trim((string) ($_POST['organizador'] ?? '')) ?: null,
        $idUsuario,
        $email,
        trim((string) ($_POST['contacto_telefono'] ?? '')) ?: null,
    ]);
    echo json_encode(['ok' => true, 'msg' => 'Solicitud enviada. Será revisada por el equipo.']);
} catch (Throwable $e) {
    error_log('evento_local_solicitud: ' . $e->getMessage());
    $limpiarImagenesSolicitud();
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'No se pudo enviar la solicitud']);
}
