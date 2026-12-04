<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/security_helper.php';
header('Content-Type: application/json; charset=utf-8');
security_session_start();

require __DIR__ . '/../core/db.php';

try {
    // 1. Verificar método
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Método no permitido');
    }

    // --- NUEVA MEJORA DE SEGURIDAD: VALIDACIÓN CSRF ---
    $tokenPost = $_POST['csrf_token'] ?? '';
    $tokenSession = $_SESSION['csrf_token'] ?? '';

    if (empty($tokenPost) || !hash_equals($tokenSession, $tokenPost)) {
        throw new Exception('Error de seguridad: La sesión ha expirado o la solicitud es inválida.');
    }
    // --------------------------------------------------

    // 2. Obtener datos (Agregamos DNI y Celular)
    $nombre  = trim($_POST['nombre'] ?? '');
    $dni     = trim($_POST['dni'] ?? '');
    $celular = trim($_POST['celular'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $asunto  = trim($_POST['asunto'] ?? '');
    $mensaje = trim($_POST['mensaje'] ?? '');
    $captcha = strtoupper(trim($_POST['captcha'] ?? ''));

    // 3. Validaciones básicas
    if (empty($nombre) || empty($email) || empty($asunto) || empty($mensaje) || empty($dni) || empty($celular)) {
        throw new Exception('Por favor completa todos los campos obligatorios.');
    }
    if (mb_strlen($asunto, 'UTF-8') > 200) {
        throw new Exception('El asunto no puede superar 200 caracteres.');
    }

    // 4. Validar Captcha
    if (!isset($_SESSION['captcha_code']) || $captcha !== $_SESSION['captcha_code']) {
        throw new Exception('El código de seguridad (Captcha) es incorrecto.');
    }

    // 5. Insertar en BD (Consulta actualizada)
    $sql = 'INSERT INTO contactos (nombre, dni, celular, email, asunto, mensaje)
            VALUES (:nombre, :dni, :celular, :email, :asunto, :mensaje)';

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':nombre'  => $nombre,
        ':dni'     => $dni,
        ':celular' => $celular,
        ':email'   => $email,
        ':asunto'  => $asunto,
        ':mensaje' => $mensaje,
    ]);

    // 6. Limpiar captcha usado
    unset($_SESSION['captcha_code']);

    echo json_encode(['ok' => true, 'msg' => '¡Mensaje enviado correctamente!'], JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {
    echo json_encode(['ok' => false, 'msg' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
?>