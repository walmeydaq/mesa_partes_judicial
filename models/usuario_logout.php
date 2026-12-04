<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/security_helper.php';
ob_start();
header('Content-Type: application/json; charset=utf-8');
security_session_start();

$_SESSION = [];

if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

session_destroy();
ob_end_clean();

// Respondemos OK para que el JS haga el window.location.href = 'index.php'
echo json_encode(['ok' => true]);
exit;