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

    // Seguridad: CSRF y Captcha
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
        throw new Exception('Alerta de seguridad: Sesión inválida.');
    }

    if (strtoupper(trim($_POST['captcha'] ?? '')) !== ($_SESSION['captcha_code'] ?? '')) {
        throw new Exception('El código de seguridad es incorrecto.');
    }

    $email = strtolower(trim($_POST['email'] ?? ''));
    $dni   = trim($_POST['dni'] ?? '');

    $pdo->beginTransaction();

    // Validar si el usuario ya existe
    $stmt = $pdo->prepare("SELECT id_usuario FROM usuario WHERE email = ? OR dni = ? LIMIT 1");
    $stmt->execute([$email, $dni]);
    if ($stmt->fetch()) {
        throw new Exception('El correo o DNI ya se encuentra registrado.');
    }

    // 1. Insertar en tabla usuario (Rol: repartidor)
    $sqlUser = "INSERT INTO usuario (nombres, apellidos, dni, email, hash_password, telefono, id_sexo, rol, fecha_registro, estado) 
                VALUES (:nom, :ape, :dni, :email, :pass, :tel, 'M', 'repartidor', NOW(), 'activo')";
    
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

    // 2. Resolver id_vehiculo: aceptar `id_vehiculo` (preferido) o `tipo_vehiculo` (slug legacy)
    $idVehiculo = (int)($_POST['id_vehiculo'] ?? 0);
    if ($idVehiculo <= 0) {
        $slugLegacy = trim((string)($_POST['tipo_vehiculo'] ?? ''));
        if ($slugLegacy !== '') {
            $stmtV = $pdo->prepare("SELECT id_vehiculo FROM vehiculos WHERE slug = ? AND estado='activo' LIMIT 1");
            $stmtV->execute([$slugLegacy]);
            $idVehiculo = (int) ($stmtV->fetchColumn() ?: 0);
        }
    } else {
        $stmtChk = $pdo->prepare("SELECT 1 FROM vehiculos WHERE id_vehiculo = ? AND estado='activo'");
        $stmtChk->execute([$idVehiculo]);
        if (!$stmtChk->fetchColumn()) {
            $idVehiculo = 0;
        }
    }
    if ($idVehiculo <= 0) {
        throw new Exception('Tipo de vehículo no válido o inactivo.');
    }

    $sqlRep = "INSERT INTO repartidores (id_usuario, id_vehiculo, placa, estado_logistico, estado)
               VALUES (:id_u, :veh, :placa, 'offline', 'en_proceso')";

    $stmtR = $pdo->prepare($sqlRep);
    $stmtR->execute([
        ':id_u'   => $idUsuario,
        ':veh'    => $idVehiculo,
        ':placa'  => !empty($_POST['placa']) ? strtoupper(trim($_POST['placa'])) : null,
    ]);

    $pdo->commit();
    unset($_SESSION['captcha_code']);

    echo json_encode(['ok' => true, 'msg' => 'Registro completado con éxito.']);

} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(['ok' => false, 'msg' => $e->getMessage()]);
}