<?php
declare(strict_types=1);
$currentPage = 'privacidad';
require_once 'core/config_load.php';
$metaRobots = 'index, follow';
$seoMetaTitle = 'Política de privacidad | ' . ($webConfig['titulo_web'] ?? 'Chincha.pe');
$seoMetaDescription = 'Política de privacidad de ' . ($webConfig['titulo_web'] ?? 'Chincha.pe') . '.';
include 'themes/' . THEME_NAME . '/header.php';
include 'themes/' . THEME_NAME . '/pages/privacidad.php';
include 'themes/' . THEME_NAME . '/footer.php';
?>
