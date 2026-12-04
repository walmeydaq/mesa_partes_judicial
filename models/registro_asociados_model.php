<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/security_helper.php';
header('Content-Type: application/json; charset=utf-8');
security_session_start();

require __DIR__ . '/../core/db.php';

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Método no permitido');
    }

    // CSRF Check
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
        throw new Exception('Sesión inválida o expirada.');
    }

    // Captcha Check
    if (strtoupper(trim($_POST['captcha'] ?? '')) !== ($_SESSION['captcha_code'] ?? '')) {
        throw new Exception('El código de seguridad es incorrecto.');
    }

    $email = strtolower(trim($_POST['email'] ?? ''));
    $dni = trim($_POST['dni'] ?? '');

    // Iniciar Transacción
    $pdo->beginTransaction();

    // 1. Validar duplicados
    $stmt = $pdo->prepare("SELECT id_usuario FROM usuario WHERE email = ? OR dni = ? LIMIT 1");
    $stmt->execute([$email, $dni]);
    if ($stmt->fetch()) {
        throw new Exception('El email o DNI ya se encuentra registrado.');
    }

    // 2. Insertar Usuario
    $sqlUser = "INSERT INTO usuario (nombres, apellidos, dni, email, hash_password, telefono, id_sexo, rol, fecha_registro, estado) 
                VALUES (:nom, :ape, :dni, :email, :pass, :tel, 'M', 'asociado', NOW(), 'activo')";
    
    $stmtU = $pdo->prepare($sqlUser);
    $stmtU->execute([
        ':nom'   => trim($_POST['nombres']),
        ':ape'   => trim($_POST['apellidos']),
        ':dni'   => $dni,
        ':email' => $email,
        ':pass'  => password_hash($_POST['password'], PASSWORD_DEFAULT),
        ':tel'   => trim($_POST['telefono'])
    ]);

    $idUsuario = $pdo->lastInsertId();

    // 3. Insertar Asociado
    $sqlAsoc = "INSERT INTO asociados (id_usuario, razon_social, nombre_comercial, estado) 
                VALUES (:id_u, :razon, :comercial, 'activo')";
    
    $stmtA = $pdo->prepare($sqlAsoc);
    $stmtA->execute([
        ':id_u'      => $idUsuario,
        ':razon'     => trim($_POST['razon_social']),
        ':comercial' => trim($_POST['nombre_comercial'])
    ]);

    $pdo->commit();
    unset($_SESSION['captcha_code']);

    echo json_encode(['ok' => true, 'msg' => 'Registro exitoso como asociado.']);

} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(['ok' => false, 'msg' => $e->getMessage()]);
}