<?php
declare(strict_types=1);
$currentPage = 'sugerencias';
require_once 'core/config_load.php';
require_once __DIR__ . '/includes/security_helper.php';

security_csrf_token();

$tituloWeb = (string) ($webConfig['titulo_web'] ?? 'Chincha.pe');
$seoMetaTitle = 'Sugerencias | ' . $tituloWeb;
$seoMetaDescription = 'Envía sugerencias, recomendaciones o ideas de mejora para ' . $tituloWeb . '. Tu opinión nos ayuda a mejorar el portal.';
$linkCanonical = site_url('sugerencias');
$metaRobots = 'index, follow';

include 'themes/' . THEME_NAME . '/header.php';
include 'themes/' . THEME_NAME . '/pages/sugerencias.php';
include 'themes/' . THEME_NAME . '/footer.php';
