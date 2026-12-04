<?php
declare(strict_types=1);
$currentPage = 'libro_reclamaciones';
require_once 'core/config_load.php';
require_once __DIR__ . '/includes/security_helper.php';
require_once __DIR__ . '/includes/libro_reclamaciones_helper.php';

security_csrf_token();

$tituloWeb = (string) ($webConfig['titulo_web'] ?? 'Chincha.pe');
$seoMetaTitle = 'Libro de reclamaciones | ' . $tituloWeb;
$seoMetaDescription = 'Libro de reclamaciones virtual de ' . $tituloWeb . '. Registra tu reclamo o queja según la normativa peruana de protección al consumidor.';
$linkCanonical = site_url('libro_reclamaciones');
$metaRobots = 'index, follow';

$libroProveedor = libro_reclamaciones_proveedor($pdo);

include 'themes/' . THEME_NAME . '/header.php';
include 'themes/' . THEME_NAME . '/pages/libro_reclamaciones.php';
include 'themes/' . THEME_NAME . '/footer.php';
