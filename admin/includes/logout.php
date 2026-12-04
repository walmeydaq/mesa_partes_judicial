<?php

require_once __DIR__ . '/../../includes/security_helper.php';
security_session_start();

// 1. Vaciar el array de sesión
$_SESSION = [];

// 2. Borrar la cookie de sesión del navegador (Igual que en tu web principal)
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// 3. Destruir la sesión
session_destroy();

// 4. ✅ REDIRECCIÓN (Diferencia clave con la web principal)
header('Location: ../index.php'); 
exit;
?>