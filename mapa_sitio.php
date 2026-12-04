<?php
declare(strict_types=1);
$currentPage = 'mapa_sitio';
require_once 'core/config_load.php';
require_once __DIR__ . '/includes/mapa_sitio_data.php';

$tituloWeb = (string) ($webConfig['titulo_web'] ?? 'Chincha.pe');
$seoMetaTitle = 'Mapa del sitio | ' . $tituloWeb;
$seoMetaDescription = 'Índice de módulos y páginas de ' . $tituloWeb . ': directorio, guía, eventos, empleos, comunidad, tienda y más.';
$linkCanonical = site_url('mapa_sitio');
$metaRobots = 'index, follow';

$mapaSecciones = mapa_sitio_secciones();

include 'themes/' . THEME_NAME . '/header.php';
include 'themes/' . THEME_NAME . '/pages/mapa_sitio.php';
include 'themes/' . THEME_NAME . '/footer.php';
