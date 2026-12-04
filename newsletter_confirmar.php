<?php
declare(strict_types=1);

/**
 * Confirmación doble opt-in del newsletter.
 */
require_once __DIR__ . '/core/config_load.php';
require_once __DIR__ . '/includes/security_helper.php';
require_once __DIR__ . '/includes/newsletter_helper.php';

security_session_start();

if (!security_rate_limit_ip('newsletter_confirmar', 30, 900)) {
    http_response_code(429);
    $res = ['ok' => false, 'msg' => 'Demasiados intentos. Espera unos minutos e inténtalo de nuevo.'];
} else {
    $token = trim((string) ($_GET['t'] ?? ''));
    $res = newsletter_confirmar($pdo, $token, $webConfig ?? null);
}

$tituloWeb = (string) ($webConfig['titulo_web'] ?? 'Chincha.pe');
$seoMetaTitle = 'Confirmación newsletter | ' . $tituloWeb;
$seoMetaDescription = 'Confirmación de suscripción al newsletter de ' . $tituloWeb . '.';
$linkCanonical = site_url('newsletter_confirmar');
$metaRobots = 'noindex, nofollow';
$newsletterResultado = $res;
$currentPage = 'newsletter_confirmar';

include 'themes/' . THEME_NAME . '/header.php';
include 'themes/' . THEME_NAME . '/pages/newsletter_resultado.php';
include 'themes/' . THEME_NAME . '/footer.php';
