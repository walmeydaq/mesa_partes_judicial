<?php
declare(strict_types=1);

/**
 * Baja del newsletter (enlace en correos).
 */
require_once __DIR__ . '/core/config_load.php';
require_once __DIR__ . '/includes/security_helper.php';
require_once __DIR__ . '/includes/newsletter_helper.php';

security_session_start();
security_csrf_token();

$newsletterResultado = null;
$newsletterPending = null;

if (!security_rate_limit_ip('newsletter_baja', 30, 900)) {
    http_response_code(429);
    $newsletterResultado = ['ok' => false, 'msg' => 'Demasiados intentos. Espera unos minutos e inténtalo de nuevo.'];
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    security_require_csrf_post();
    $row = newsletter_resolver_baja($pdo);
    if (!$row) {
        $newsletterResultado = ['ok' => false, 'msg' => 'El enlace de baja no es válido.'];
    } else {
        $newsletterResultado = newsletter_dar_baja_fila($pdo, $row);
    }
} else {
    $row = newsletter_resolver_baja($pdo);
    if (!$row) {
        $newsletterResultado = ['ok' => false, 'msg' => 'El enlace de baja no es válido.'];
    } elseif ((string) $row['estado'] === 'baja') {
        $newsletterResultado = ['ok' => true, 'msg' => 'Tu correo ya estaba dado de baja del newsletter.'];
    } else {
        $newsletterPending = [
            'email' => (string) $row['email'],
            'token' => trim((string) ($_GET['t'] ?? '')),
            'id' => (int) $row['id_suscriptor'],
            'sig' => trim((string) ($_GET['s'] ?? '')),
        ];
    }
}

$tituloWeb = (string) ($webConfig['titulo_web'] ?? 'Chincha.pe');
$seoMetaTitle = 'Baja newsletter | ' . $tituloWeb;
$seoMetaDescription = 'Cancelar suscripción al newsletter de ' . $tituloWeb . '.';
$linkCanonical = site_url('newsletter_baja');
$metaRobots = 'noindex, nofollow';
$currentPage = 'newsletter_baja';

include 'themes/' . THEME_NAME . '/header.php';
include 'themes/' . THEME_NAME . '/pages/newsletter_resultado.php';
include 'themes/' . THEME_NAME . '/footer.php';
