<?php
declare(strict_types=1);

/**
 * Reenvío de correo de verificación (sesión de usuario).
 */
require_once __DIR__ . '/../includes/security_helper.php';
header('Content-Type: application/json; charset=utf-8');
security_session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'msg' => 'Método no permitido']);
    exit;
}

if (!isset($_SESSION['usuario'])) {
    echo json_encode(['ok' => false, 'msg' => 'Debes iniciar sesión.']);
    exit;
}

$tokenPost = (string) ($_POST['csrf_token'] ?? '');
$tokenSession = (string) ($_SESSION['csrf_token'] ?? '');
if ($tokenPost === '' || $tokenSession === '' || !hash_equals($tokenSession, $tokenPost)) {
    echo json_encode(['ok' => false, 'msg' => 'Sesión inválida. Recarga la página.']);
    exit;
}

require __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../includes/usuario_email_verificacion_helper.php';

$id = (int) ($_SESSION['usuario']['id'] ?? $_SESSION['usuario']['id_usuario'] ?? 0);
$stmtCfg = $pdo->query('SELECT * FROM configuracion LIMIT 1');
$cfgMail = $stmtCfg ? ($stmtCfg->fetch(PDO::FETCH_ASSOC) ?: []) : [];
$resultado = usuario_email_enviar_verificacion($pdo, $id, $cfgMail, true);
echo json_encode($resultado, JSON_UNESCAPED_UNICODE);
