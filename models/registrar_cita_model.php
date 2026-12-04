<?php
require_once __DIR__ . '/../includes/security_helper.php';
security_session_start();
header('Content-Type: application/json; charset=utf-8');

try {
    require_once __DIR__ . '/../../core/db.php';
    $action = $_REQUEST['action'] ?? '';

    if ($action === 'get_tipos') {
        $stmt = $pdo->query("SELECT id_tipo, descripcion FROM tipos_atencion ORDER BY id_tipo ASC");
        $tipos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['ok' => true, 'data' => $tipos]);
        exit;
    }

    if ($action === 'public_save') {
        // Validar Captcha de imagen
        $captcha_user = strtoupper(trim($_POST['captcha_user'] ?? ''));
        $captcha_real = strtoupper($_SESSION['captcha_code'] ?? '');

        if (empty($captcha_user) || $captcha_user !== $captcha_real) {
            throw new Exception('El código de seguridad es incorrecto.');
        }

        if (empty($_POST['dni']) || empty($_POST['nombre']) || empty($_POST['fecha']) || empty($_POST['tipo'])) {
            throw new Exception('Faltan datos obligatorios.');
        }

        $sql = "INSERT INTO programar_cita (dni, consultante, celular, fecha_cita, id_tipo_atencion, estado) 
                VALUES (?, ?, ?, ?, ?, 'PROGRAMADO')";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            trim($_POST['dni']), 
            trim($_POST['nombre']), 
            trim($_POST['celular']), 
            $_POST['fecha'], 
            $_POST['tipo']
        ]);

        unset($_SESSION['captcha_code']);
        echo json_encode(['ok' => true]);
        exit;
    }

} catch (Throwable $e) {
    security_json_error($e);
}