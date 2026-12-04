<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/security_helper.php';
header('Content-Type: application/json; charset=utf-8');
security_session_start();

require __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../includes/client_ip.php';
require_once __DIR__ . '/../includes/trabaja_cv_helper.php';
require_once __DIR__ . '/../includes/trabaja_con_nosotros_helper.php';

/**
 * @param array<string, mixed> $extra
 */
function trabaja_pub_fail(string $msg, array $extra = []): void
{
    echo json_encode(array_merge(['ok' => false, 'msg' => $msg], $extra), JSON_UNESCAPED_UNICODE);
    exit;
}

$action = trim((string) ($_GET['action'] ?? $_POST['action'] ?? ''));

try {
    if ($action === 'puestos_vigentes') {
        $rows = trabaja_puestos_listar($pdo, 'vigente');
        echo json_encode(['ok' => true, 'data' => $rows], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action !== 'enviar') {
        http_response_code(400);
        trabaja_pub_fail('Acción no válida.');
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        trabaja_pub_fail('Método no permitido.');
    }

    $tokenPost = (string) ($_POST['csrf_token'] ?? '');
    $tokenSession = (string) ($_SESSION['csrf_token'] ?? '');
    if ($tokenPost === '' || $tokenSession === '' || !hash_equals($tokenSession, $tokenPost)) {
        trabaja_pub_fail('Sesión inválida o expirada. Recarga la página.');
    }

    $captchaUser = strtoupper(trim((string) ($_POST['captcha'] ?? '')));
    $captchaReal = strtoupper((string) ($_SESSION['captcha_code'] ?? ''));
    if ($captchaReal === '' || $captchaUser === '' || $captchaUser !== $captchaReal) {
        trabaja_pub_fail('El código de seguridad es incorrecto o ha caducado.');
    }

    $nombres = trim((string) ($_POST['nombres'] ?? ''));
    $apellidos = trim((string) ($_POST['apellidos'] ?? ''));
    $dni = preg_replace('/\D+/', '', (string) ($_POST['dni'] ?? '')) ?? '';
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $telefono = preg_replace('/\D+/', '', (string) ($_POST['telefono'] ?? '')) ?? '';
    $mensaje = trim((string) ($_POST['mensaje'] ?? ''));

    if ($nombres === '' || $apellidos === '' || $dni === '' || $email === '' || $telefono === '') {
        trabaja_pub_fail('Completa todos los campos obligatorios.');
    }
    if (strlen($dni) !== 8) {
        trabaja_pub_fail('El DNI debe tener 8 dígitos.');
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        trabaja_pub_fail('Correo electrónico no válido.');
    }
    if (strlen($telefono) < 6 || strlen($telefono) > 15) {
        trabaja_pub_fail('Ingresa un teléfono o WhatsApp válido.');
    }
    if (mb_strlen($nombres) > 100 || mb_strlen($apellidos) > 100) {
        trabaja_pub_fail('Nombres o apellidos demasiado largos.');
    }
    if (mb_strlen($mensaje) > 2000) {
        trabaja_pub_fail('El mensaje es demasiado largo.');
    }

    $puestosRaw = $_POST['puestos'] ?? [];
    if (!is_array($puestosRaw)) {
        $puestosRaw = [$puestosRaw];
    }
    $idsPuesto = trabaja_puestos_filtrar_vigentes_ids($pdo, array_map('intval', $puestosRaw));
    if ($idsPuesto === []) {
        trabaja_pub_fail('Selecciona al menos un puesto vigente al que postulas.');
    }

    $cv = trabaja_cv_guardar_upload($_FILES['cv'] ?? []);
    if (!$cv['ok']) {
        trabaja_pub_fail((string) ($cv['msg'] ?? 'No se pudo guardar el CV.'));
    }

    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare(
            'INSERT INTO trabaja_postulacion
             (nombres, apellidos, dni, email, telefono, mensaje, cv_ruta, cv_nombre_original, estado_revision, ip)
             VALUES
             (:n, :a, :dni, :email, :tel, :msg, :ruta, :orig, \'nuevo\', :ip)'
        );
        $st->execute([
            ':n' => $nombres,
            ':a' => $apellidos,
            ':dni' => $dni,
            ':email' => $email,
            ':tel' => $telefono,
            ':msg' => $mensaje !== '' ? $mensaje : null,
            ':ruta' => (string) $cv['ruta'],
            ':orig' => (string) ($cv['nombre_original'] ?? 'cv.pdf'),
            ':ip' => client_ip(),
        ]);
        $idPost = (int) $pdo->lastInsertId();
        trabaja_postulacion_sync_puestos($pdo, $idPost, $idsPuesto);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        trabaja_cv_eliminar((string) ($cv['ruta'] ?? ''));
        throw $e;
    }

    unset($_SESSION['captcha_code']);
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    try {
        trabaja_postulaciones_purgar_vencidas($pdo);
    } catch (Throwable $e) {
        error_log('trabaja purge tras envio: ' . $e->getMessage());
    }

    echo json_encode([
        'ok' => true,
        'msg' => 'Tu postulación se envió correctamente. Pronto revisaremos tu información.',
        'csrf_token' => $_SESSION['csrf_token'],
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('trabaja_con_nosotros_model: ' . $e->getMessage());
    trabaja_pub_fail('Error en el servidor. Inténtalo más tarde.');
}
