<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/security_helper.php';
header('Content-Type: application/json; charset=utf-8');

security_session_start();

if (!isset($_SESSION['usuario'])) {
    echo json_encode(['logged' => false]);
    exit;
}

$u = $_SESSION['usuario'];
$id = (int) ($u['id'] ?? $u['id_usuario'] ?? 0);

echo json_encode([
    'logged'    => true,
    'id'        => $id,
    'nombres'   => $u['nombres'] ?? '',
    'apellidos' => $u['apellidos'] ?? '',
    'email'     => $u['email'] ?? '',
    'rol'       => $u['rol'] ?? '',
]);
