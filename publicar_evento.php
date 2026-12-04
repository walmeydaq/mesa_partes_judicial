<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/url_helper.php';
require_once __DIR__ . '/includes/security_helper.php';

security_session_start();

$destino = site_url_cuenta('publicar_evento');

if (empty($_SESSION['usuario']['id'])) {
    header('Location: ' . site_url('login', ['redir' => $destino]));
    exit;
}

header('Location: ' . $destino, true, 302);
exit;
