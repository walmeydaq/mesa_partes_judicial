<?php
declare(strict_types=1);

header('Content-Type: text/plain; charset=UTF-8');

require_once __DIR__ . '/core/config_load.php';
require_once __DIR__ . '/includes/seo_helper.php';

/** @var array<string, mixed> $webConfig */
$webConfig = isset($webConfig) && is_array($webConfig) ? $webConfig : obtenerConfiguracion();
$base = seo_base_url($webConfig);
$sitemapUrl = ($base !== '' ? $base : '') . '/sitemap.xml';

echo "User-agent: *\n";
echo "Allow: /\n";
echo "\n";
echo "Disallow: /admin/\n";
echo "Disallow: /modules/cuenta/\n";
echo "Disallow: /core/\n";
echo "Disallow: /includes/\n";
echo "\n";
if ($base !== '') {
    echo 'Sitemap: ' . $sitemapUrl . "\n";
}
