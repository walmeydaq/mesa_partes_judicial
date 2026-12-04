<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/security_helper.php';
header('Content-Type: application/json; charset=utf-8');
security_session_start();

require __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../includes/client_ip.php';
require_once __DIR__ . '/../includes/usuario_email_verificacion_helper.php';
require_once __DIR__ . '/../includes/usuario_perfil_helper.php';

/**
 * @param array<string, mixed> $extra
 */
function registro_json_fail(string $msg, array $extra = []): void
{
    if (!isset($_SESSION['registro_intentos'])) {
        $_SESSION['registro_intentos'] = 0;
    }
    $_SESSION['registro_intentos'] = (int) $_SESSION['registro_intentos'] + 1;
    $needCaptcha = ((int) $_SESSION['registro_intentos']) >= 1;
    echo json_encode(array_merge([
        'ok' => false,
        'msg' => $msg,
        'need_captcha' => $needCaptcha,
    ], $extra));
    exit;
}

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['ok' => false, 'msg' => 'Método no permitido']);
        exit;
    }

    if (!security_rate_limit_ip('registro_public', 15, 900)) {
        http_response_code(429);
        echo json_encode([
            'ok' => false,
            'msg' => 'Demasiados intentos desde esta dirección. Espera unos minutos e inténtalo de nuevo.',
            'need_captcha' => true,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if (!isset($_SESSION['registro_intentos'])) {
        $_SESSION['registro_intentos'] = 0;
    }
    $intentosPrev = (int) $_SESSION['registro_intentos'];

    $tokenPost = $_POST['csrf_token'] ?? '';
    $tokenSession = $_SESSION['csrf_token'] ?? '';
    if ($tokenPost === '' || $tokenSession === '' || !hash_equals($tokenSession, $tokenPost)) {
        registro_json_fail('Alerta de seguridad: La sesión ha expirado o la solicitud es inválida.');
    }

    if ($intentosPrev >= 1) {
        $captchaUser = strtoupper(trim((string) ($_POST['captcha'] ?? '')));
        $captchaReal = (string) ($_SESSION['captcha_code'] ?? '');
        if ($captchaReal === '' || $captchaUser === '' || $captchaUser !== strtoupper($captchaReal)) {
            registro_json_fail('El código de seguridad es incorrecto o ha caducado. Actualiza la imagen e inténtalo de nuevo.');
        }
    }

    if (($_POST['acepto_terminos'] ?? '') !== '1') {
        registro_json_fail('Debes aceptar los Términos de servicio y la Política de privacidad para registrarte.');
    }

    $nombres   = trim((string) ($_POST['nombres']   ?? ''));
    $apellidos = trim((string) ($_POST['apellidos'] ?? ''));
    $dni       = trim((string) ($_POST['dni']       ?? ''));
    $email     = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password  = (string) ($_POST['password'] ?? '');
    $whatsappRaw = (string) ($_POST['whatsapp'] ?? '');
    $valWa = usuario_validar_whatsapp_registro($whatsappRaw);
    if (!$valWa['ok']) {
        registro_json_fail($valWa['msg'] ?? 'Ingresa un número de WhatsApp válido.');
    }
    $whatsapp = (string) $valWa['digits'];

    if ($nombres === '' || $apellidos === '' || $dni === '' || $email === '' || $password === '') {
        registro_json_fail('Complete todos los campos obligatorios.');
    }

    if (strlen($dni) !== 8 || !ctype_digit($dni)) {
        registro_json_fail('El DNI debe tener 8 dígitos.');
    }

    if (strlen($password) < 8) {
        registro_json_fail('La contraseña debe tener al menos 8 caracteres.');
    }
    if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
        registro_json_fail('La contraseña debe incluir letras y números.');
    }

    $stmt = $pdo->prepare('SELECT id_usuario FROM usuario WHERE email = :email LIMIT 1');
    $stmt->execute([':email' => $email]);
    if ($stmt->fetch()) {
        registro_json_fail('El email ya está registrado.');
    }

    $stmt = $pdo->prepare('SELECT id_usuario FROM usuario WHERE dni = :dni LIMIT 1');
    $stmt->execute([':dni' => $dni]);
    if ($stmt->fetch()) {
        registro_json_fail('El DNI ya está registrado.');
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $ipRegistro = client_ip();
    $sql = 'INSERT INTO usuario
            (nombres, apellidos, dni, email, email_verificado, hash_password, telefono, whatsapp, id_sexo, fecha_nacimiento, fecha_registro, rol, fecha_ult_acceso, ultima_ip)
            VALUES
            (:nombres, :apellidos, :dni, :email, 0, :hash_password, :telefono, :whatsapp, NULL, NULL, NOW(), \'usuario\', NOW(), :ultima_ip)';

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':nombres'       => $nombres,
        ':apellidos'     => $apellidos,
        ':dni'           => $dni,
        ':email'         => $email,
        ':hash_password' => $hash,
        ':telefono'      => $whatsapp,
        ':whatsapp'      => $whatsapp,
        ':ultima_ip'     => $ipRegistro,
    ]);

    $nuevoId = (int) $pdo->lastInsertId();

    $stmtCfg = $pdo->query('SELECT * FROM configuracion LIMIT 1');
    $cfgMail = $stmtCfg ? ($stmtCfg->fetch(PDO::FETCH_ASSOC) ?: []) : [];
    $envio = usuario_email_enviar_verificacion($pdo, $nuevoId, $cfgMail, false);
    $msgOk = 'Usuario registrado correctamente.';
    if (!$envio['ok']) {
        $msgOk = 'Cuenta creada. No se pudo enviar el correo de verificación; podrás reenviarlo más adelante.';
        error_log('registro_model email verif: ' . ($envio['msg'] ?? ''));
    } else {
        $msgOk = 'Usuario registrado correctamente. Te enviamos un correo para verificar tu cuenta.';
    }

    session_regenerate_id(true);

    $_SESSION['usuario'] = [
        'id'         => $nuevoId,
        'nombres'    => $nombres,
        'apellidos'  => $apellidos,
        'email'      => $email,
        'rol'        => 'usuario',
        'url_imagen' => '',
        'email_verificado' => 0,
    ];

    $_SESSION['registro_intentos'] = 0;
    unset($_SESSION['captcha_code']);
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    echo json_encode([
        'ok' => true,
        'msg' => $msgOk,
        'email_enviado' => (bool) ($envio['ok'] ?? false),
        'redir' => '/aviso_verificacion_correo/',
    ]);
} catch (Throwable $e) {
    error_log('registro_model: ' . $e->getMessage());
    registro_json_fail('Error en el servidor. Inténtalo más tarde.');
}
