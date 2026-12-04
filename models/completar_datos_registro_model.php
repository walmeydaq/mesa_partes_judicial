<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/security_helper.php';
header('Content-Type: application/json; charset=utf-8');
security_session_start();

require __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../includes/usuario_perfil_helper.php';
require_once __DIR__ . '/../includes/usuario_chincha_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'msg' => 'Método no permitido']);
    exit;
}

$idUsuario = (int) ($_SESSION['usuario']['id'] ?? 0);
if ($idUsuario <= 0) {
    echo json_encode(['ok' => false, 'msg' => 'Debes iniciar sesión.']);
    exit;
}

$tokenPost = $_POST['csrf_token'] ?? '';
$tokenSession = $_SESSION['csrf_token'] ?? '';
if ($tokenPost === '' || $tokenSession === '' || !hash_equals($tokenSession, $tokenPost)) {
    echo json_encode(['ok' => false, 'msg' => 'Sesión inválida o expirada.']);
    exit;
}

$stActual = $pdo->prepare('SELECT dni, nombres, apellidos, telefono, whatsapp FROM usuario WHERE id_usuario = :id LIMIT 1');
$stActual->execute([':id' => $idUsuario]);
$rowActual = $stActual->fetch(PDO::FETCH_ASSOC) ?: [];
$dniActual = preg_replace('/\D+/', '', (string) ($rowActual['dni'] ?? '')) ?? '';
$dniActual = substr($dniActual, 0, 8);
$tieneDniGuardado = strlen($dniActual) === 8;
$tieneCelularGuardado = usuario_tiene_contacto_telefonico($rowActual);
$whatsappGuardar = null;

if (!$tieneCelularGuardado) {
    $valWa = usuario_validar_whatsapp_registro((string) ($_POST['whatsapp'] ?? $_POST['telefono'] ?? ''));
    if (!$valWa['ok']) {
        echo json_encode(['ok' => false, 'msg' => $valWa['msg'] ?? 'Ingresa tu número de celular o WhatsApp.']);
        exit;
    }
    $whatsappGuardar = (string) $valWa['digits'];
}

$dni = preg_replace('/\D+/', '', (string) ($_POST['dni'] ?? '')) ?? '';
$dni = substr($dni, 0, 8);
$nombres = trim((string) ($_POST['nombres'] ?? ''));
$apellidos = trim((string) ($_POST['apellidos'] ?? ''));

if (strlen($dni) !== 8) {
    echo json_encode(['ok' => false, 'msg' => 'Ingrese un DNI de 8 dígitos.']);
    exit;
}

if ($tieneDniGuardado) {
    if ($dni !== $dniActual) {
        echo json_encode(['ok' => false, 'msg' => 'El DNI de la cuenta no se puede cambiar aquí.']);
        exit;
    }
    $nombres = trim((string) ($rowActual['nombres'] ?? ''));
    $apellidos = trim((string) ($rowActual['apellidos'] ?? ''));
} else {
    if ($nombres === '' || $apellidos === '') {
        echo json_encode(['ok' => false, 'msg' => 'Consulte el DNI para obtener nombres y apellidos.']);
        exit;
    }
    $stDup = $pdo->prepare('SELECT id_usuario FROM usuario WHERE dni = :dni AND id_usuario <> :id LIMIT 1');
    $stDup->execute([':dni' => $dni, ':id' => $idUsuario]);
    if ($stDup->fetchColumn()) {
        echo json_encode(['ok' => false, 'msg' => 'Ese DNI ya está registrado en otra cuenta.']);
        exit;
    }
}

$idSexoRaw = trim((string) ($_POST['id_sexo'] ?? ''));
$fechaRaw = trim((string) ($_POST['fecha_nacimiento'] ?? ''));

if ($idSexoRaw === '') {
    echo json_encode(['ok' => false, 'msg' => 'Selecciona el sexo.']);
    exit;
}

$chk = $pdo->prepare('SELECT 1 FROM sexo WHERE id_sexo = :id LIMIT 1');
$chk->execute([':id' => $idSexoRaw]);
if (!$chk->fetchColumn()) {
    echo json_encode(['ok' => false, 'msg' => 'Opción de sexo no válida.']);
    exit;
}
$idSexo = $idSexoRaw;

$valFecha = usuario_validar_fecha_nacimiento_registro($fechaRaw);
if (!$valFecha['ok']) {
    echo json_encode(['ok' => false, 'msg' => $valFecha['msg'] ?? 'Fecha de nacimiento no válida.']);
    exit;
}
$fechaNac = (string) $valFecha['fecha'];

$ubi = usuario_chincha_parse_ubicacion_post($pdo, $_POST);
if (!$ubi['ok']) {
    echo json_encode(['ok' => false, 'msg' => $ubi['msg'] ?? 'Datos de ubicación incompletos.']);
    exit;
}

$com = usuario_parse_acepta_comunicaciones_post($_POST);
if (!$com['ok']) {
    echo json_encode(['ok' => false, 'msg' => $com['msg'] ?? 'Indica si autorizas comunicaciones comerciales.']);
    exit;
}

$fotoSubida = !empty($_FILES['foto'])
    && isset($_FILES['foto']['error'])
    && (int) $_FILES['foto']['error'] === UPLOAD_ERR_OK;

try {
    $pdo->beginTransaction();

    if ($whatsappGuardar !== null) {
        $stmt = $pdo->prepare(
            'UPDATE usuario SET
                dni = :dni,
                nombres = :nombres,
                apellidos = :apellidos,
                id_sexo = :sexo,
                fecha_nacimiento = :fec,
                naciste_chincha = :nac,
                vives_chincha = :viv,
                id_distrito = :dist,
                acepta_comunicaciones_comerciales = :com,
                telefono = :tel,
                whatsapp = :wa
             WHERE id_usuario = :id LIMIT 1'
        );
        $stmt->execute([
            ':dni' => $dni,
            ':nombres' => $nombres,
            ':apellidos' => $apellidos,
            ':sexo' => $idSexo,
            ':fec'  => $fechaNac,
            ':nac'  => $ubi['naciste'],
            ':viv'  => $ubi['vives'],
            ':dist' => $ubi['id_distrito'],
            ':com'  => (int) $com['valor'],
            ':tel'  => $whatsappGuardar,
            ':wa'   => $whatsappGuardar,
            ':id'   => $idUsuario,
        ]);
    } else {
        $stmt = $pdo->prepare(
            'UPDATE usuario SET
                dni = :dni,
                nombres = :nombres,
                apellidos = :apellidos,
                id_sexo = :sexo,
                fecha_nacimiento = :fec,
                naciste_chincha = :nac,
                vives_chincha = :viv,
                id_distrito = :dist,
                acepta_comunicaciones_comerciales = :com
             WHERE id_usuario = :id LIMIT 1'
        );
        $stmt->execute([
            ':dni' => $dni,
            ':nombres' => $nombres,
            ':apellidos' => $apellidos,
            ':sexo' => $idSexo,
            ':fec'  => $fechaNac,
            ':nac'  => $ubi['naciste'],
            ':viv'  => $ubi['vives'],
            ':dist' => $ubi['id_distrito'],
            ':com'  => (int) $com['valor'],
            ':id'   => $idUsuario,
        ]);
    }

    if (!empty($_SESSION['usuario']) && is_array($_SESSION['usuario'])) {
        $_SESSION['usuario']['nombres'] = $nombres;
        $_SESSION['usuario']['apellidos'] = $apellidos;
    }

    if ($fotoSubida) {
        require_once __DIR__ . '/usuario_foto_perfil_helper.php';
        $res = usuario_procesar_foto_perfil_upload($pdo, $idUsuario, $_FILES['foto']);
        if (!$res['ok']) {
            $pdo->rollBack();
            echo json_encode(['ok' => false, 'msg' => $res['msg']]);
            exit;
        }
        if (!empty($res['db_url'])) {
            $_SESSION['usuario']['url_imagen'] = $res['db_url'];
        }
    }

    $pdo->commit();

    usuario_perfil_marcar_registro_completo();

    $redir = '/cuenta/';
    $pending = trim((string) ($_SESSION['post_login_redir'] ?? ''));
    if ($pending !== '') {
        $parts = parse_url($pending);
        $isInternal = !isset($parts['scheme']) && !isset($parts['host']) && !str_starts_with($pending, '//');
        if ($isInternal) {
            $redir = str_starts_with($pending, '/') ? $pending : ('/' . ltrim($pending, '/'));
        }
        unset($_SESSION['post_login_redir']);
    }

    echo json_encode(['ok' => true, 'msg' => 'Datos actualizados.', 'redir' => $redir]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('completar_datos_registro_model: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'No se pudieron guardar los datos.']);
}
