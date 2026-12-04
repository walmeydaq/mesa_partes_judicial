<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../includes/security_helper.php';
require_once __DIR__ . '/../includes/se_busca_helper.php';
require_once __DIR__ . '/../includes/comunidad_helper.php';
require_once __DIR__ . '/../includes/rate_limiter.php';
require_once __DIR__ . '/../includes/client_ip.php';

security_session_start();

if (empty($_SESSION['usuario']['id']) && empty($_SESSION['usuario']['id_usuario'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Debe iniciar sesión para publicar un aviso.']);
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
    echo json_encode(['ok' => false, 'error' => 'Debe iniciar sesión para publicar un aviso.']);
    exit;
}

if (!se_busca_puede_publicar($pdo, $idUsuario)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Solo los miembros activos de la Comunidad pueden publicar avisos en Se busca.']);
    exit;
}

$rl = rate_limit_hit('se_busca_solicitud', client_ip(), 5, 3600);
if ($rl['blocked']) {
    http_response_code(429);
    echo json_encode(['ok' => false, 'error' => 'Demasiadas solicitudes. Intente más tarde.']);
    exit;
}

$tipo = trim((string) ($_POST['tipo'] ?? ''));
if (!se_busca_tipo_es_valido($tipo)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Tipo no válido. Elija persona o animal.']);
    exit;
}

$titulo = trim((string) ($_POST['titulo'] ?? ''));
$nombreBuscado = trim((string) ($_POST['nombre_buscado'] ?? ''));
$descripcion = trim((string) ($_POST['descripcion'] ?? ''));

if ($titulo === '' || mb_strlen($titulo) > 160) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'El título es obligatorio (máx. 160 caracteres).']);
    exit;
}
if ($nombreBuscado === '' || mb_strlen($nombreBuscado) > 120) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'El nombre de quien se busca es obligatorio (máx. 120).']);
    exit;
}
if ($descripcion === '' || mb_strlen($descripcion) > 2000) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'La descripción es obligatoria (máx. 2000 caracteres).']);
    exit;
}

$edadAprox = trim((string) ($_POST['edad_aprox'] ?? '')) ?: null;
$sexo = trim((string) ($_POST['sexo'] ?? '')) ?: null;
$rasgos = trim((string) ($_POST['rasgos'] ?? '')) ?: null;
$especie = trim((string) ($_POST['especie'] ?? '')) ?: null;
$raza = trim((string) ($_POST['raza'] ?? '')) ?: null;
$color = trim((string) ($_POST['color'] ?? '')) ?: null;
$tamanio = trim((string) ($_POST['tamanio'] ?? '')) ?: null;

if ($tipo === 'persona') {
    $especie = $raza = $color = $tamanio = null;
} else {
    $edadAprox = $sexo = $rasgos = null;
    if ($especie === null || $especie === '') {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Indique la especie del animal.']);
        exit;
    }
}

$fechaExtravioRaw = trim((string) ($_POST['fecha_extravio'] ?? ''));
$fechaExtravio = null;
if ($fechaExtravioRaw !== '') {
    $dt = DateTime::createFromFormat('Y-m-d', $fechaExtravioRaw);
    if (!$dt || $dt->format('Y-m-d') !== $fechaExtravioRaw) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Fecha de extravío no válida.']);
        exit;
    }
    $fechaExtravio = $fechaExtravioRaw;
}

$lat = se_busca_parse_coord($_POST['latitud'] ?? null);
$lng = se_busca_parse_coord($_POST['longitud'] ?? null);
if (!se_busca_coords_validas($lat, $lng)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Ubicación en mapa no válida. Mueva el mapa para marcar el punto.']);
    exit;
}

$direccion = trim((string) ($_POST['direccion_referencia'] ?? '')) ?: null;

$wa = se_busca_normalizar_whatsapp((string) ($_POST['whatsapp_contacto'] ?? ''));
if (!se_busca_whatsapp_valido($wa)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'WhatsApp de contacto inválido (9 a 15 dígitos).']);
    exit;
}

$tieneRec = se_busca_parse_bool($_POST['tiene_recompensa'] ?? 0);
$recompensaMonto = null;
$recompensaDetalle = trim((string) ($_POST['recompensa_detalle'] ?? '')) ?: null;
if ($tieneRec === 1) {
    $montoRaw = trim((string) ($_POST['recompensa_monto'] ?? ''));
    if ($montoRaw !== '') {
        if (!is_numeric($montoRaw) || (float) $montoRaw < 0) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Monto de recompensa no válido.']);
            exit;
        }
        $recompensaMonto = round((float) $montoRaw, 2);
    }
    if ($recompensaMonto === null && ($recompensaDetalle === null || $recompensaDetalle === '')) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Indique el monto o el detalle de la recompensa.']);
        exit;
    }
} else {
    $recompensaDetalle = null;
}

$archivos = se_busca_files_desde_request('foto_imagen');
if ($archivos === []) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Debe subir al menos una foto.']);
    exit;
}
if (count($archivos) > 5) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Puede subir como máximo 5 fotos.']);
    exit;
}

$urlsSubidas = [];
$docUrl = null;

foreach ($archivos as $archivo) {
    if (($archivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        foreach ($urlsSubidas as $url) {
            se_busca_borrar_archivo_relativo($url);
        }
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Error al subir una de las fotos.']);
        exit;
    }
    $resImg = se_busca_subir_imagen($archivo);
    if (!$resImg['ok'] || empty($resImg['db_url'])) {
        foreach ($urlsSubidas as $url) {
            se_busca_borrar_archivo_relativo($url);
        }
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => $resImg['msg'] ?? 'No se pudo procesar una de las imágenes']);
        exit;
    }
    $urlsSubidas[] = (string) $resImg['db_url'];
}

if ($tipo === 'persona') {
    if (empty($_FILES['documento_policial']) || (int) ($_FILES['documento_policial']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        foreach ($urlsSubidas as $url) {
            se_busca_borrar_archivo_relativo($url);
        }
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Para personas debe adjuntar el documento policial de pérdida.']);
        exit;
    }
    $resDoc = se_busca_guardar_documento($_FILES['documento_policial']);
    if (!$resDoc['ok'] || empty($resDoc['db_url'])) {
        foreach ($urlsSubidas as $url) {
            se_busca_borrar_archivo_relativo($url);
        }
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => $resDoc['msg'] ?? 'No se pudo guardar el documento policial.']);
        exit;
    }
    $docUrl = (string) $resDoc['db_url'];
}

try {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare(
        'INSERT INTO se_busca_aviso
         (id_usuario, tipo, titulo, nombre_buscado, descripcion, edad_aprox, sexo, rasgos,
          especie, raza, color, tamanio, fecha_extravio, direccion_referencia, latitud, longitud,
          url_documento_policial, tiene_recompensa, recompensa_monto, recompensa_detalle,
          whatsapp_contacto, estado)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, \'pendiente\')'
    );
    $stmt->execute([
        $idUsuario,
        $tipo,
        $titulo,
        $nombreBuscado,
        $descripcion,
        $edadAprox,
        $sexo,
        $rasgos,
        $especie,
        $raza,
        $color,
        $tamanio,
        $fechaExtravio,
        $direccion,
        $lat,
        $lng,
        $docUrl,
        $tieneRec,
        $recompensaMonto,
        $recompensaDetalle,
        $wa,
    ]);
    $idAviso = (int) $pdo->lastInsertId();
    se_busca_guardar_imagenes($pdo, $idAviso, $urlsSubidas);
    se_busca_asignar_slug($pdo, $idAviso, $tipo, $titulo);
    $pdo->commit();
    se_busca_invalidar_cache();
    echo json_encode([
        'ok' => true,
        'msg' => 'Aviso enviado. Será revisado antes de publicarse en Se busca.',
        'id_aviso' => $idAviso,
    ]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('se_busca_solicitud: ' . $e->getMessage());
    foreach ($urlsSubidas as $url) {
        se_busca_borrar_archivo_relativo($url);
    }
    if ($docUrl) {
        se_busca_borrar_archivo_relativo($docUrl);
    }
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'No se pudo enviar el aviso']);
}
