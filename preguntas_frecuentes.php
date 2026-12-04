<?php
declare(strict_types=1);
$currentPage = 'preguntas_frecuentes';
require_once 'core/config_load.php';
require_once __DIR__ . '/includes/preguntas_frecuentes_data.php';

$tituloWeb = (string) ($webConfig['titulo_web'] ?? 'Chincha.pe');
$seoMetaTitle = 'Preguntas frecuentes | ' . $tituloWeb;
$seoMetaDescription = 'Manual y preguntas frecuentes de ' . $tituloWeb . ': cuenta, directorio, comunidad, marketplace, empleos, eventos y más.';
$linkCanonical = site_url('preguntas_frecuentes');
$metaRobots = 'index, follow';

$faqCategorias = preguntas_frecuentes_categorias();

include 'themes/' . THEME_NAME . '/header.php';
include 'themes/' . THEME_NAME . '/pages/preguntas_frecuentes.php';
include 'themes/' . THEME_NAME . '/footer.php';
