<?php
    require_once __DIR__ . '/includes/security_helper.php';
    security_session_start();
    security_send_headers(false);
    
    // Permitir que el admin siga viendo la web para pruebas
    if (($webConfig['modo_sistema'] ?? 'produccion') === 'mantenimiento') {
        $usuarioSesion = $_SESSION['usuario'] ?? null;
        if (!isset($usuarioSesion) || $usuarioSesion['rol'] !== 'admin') {
            include 'mantenimiento.php';
            exit;
        }
    }
    $usuario = $_SESSION['usuario'] ?? null;

    if (!isset($currentPage)) {
        $currentPage = '';
    }

    // Configuración base URL canónica (url_web; no HTTP_HOST arbitrario)
    require_once __DIR__ . '/includes/seo_helper.php';
    $baseUrl  = seo_base_url(isset($webConfig) && is_array($webConfig) ? $webConfig : null);
    $requestUri = $_SERVER['REQUEST_URI'] ?? '/';

    // 2. METADATOS

    $metaTitle = $webConfig['titulo_web']; 
    $metaDescription = $webConfig['descripcion_web']; 
    
    $logoPath = $webConfig['url_logo'];
    $metaImage = seo_absolute_url((string) $logoPath, $baseUrl);
    $metaImageAlt = (string) ($webConfig['titulo_web'] ?? '');
    $metaImageWidth = null;
    $metaImageHeight = null;
    
    if (!isset($metaOgType)) {
        $metaOgType = 'website';
    }

    if (isset($productoMeta) && is_array($productoMeta)) {
        if (!empty($productoMeta['nombre'])) {
            $metaTitle = $productoMeta['nombre'] . ' | ' . $webConfig['titulo_web'];
        }
        if (!empty($productoMeta['descripcion'])) {
            $metaDescription = mb_substr(strip_tags($productoMeta['descripcion']), 0, 155, 'UTF-8');
        }
        if (!empty($productoMeta['url_imagen'])) {
            $ogPath = seo_og_image_for_facebook((string) $productoMeta['url_imagen']);
            $metaImage = seo_absolute_url($ogPath, $baseUrl);
            $imgSize = seo_probe_image_size($ogPath);
            if ($imgSize !== null) {
                $metaImageWidth = $imgSize['width'];
                $metaImageHeight = $imgSize['height'];
            }
        }
    }

    if (isset($seoMetaTitle) && is_string($seoMetaTitle) && $seoMetaTitle !== '') {
        $metaTitle = $seoMetaTitle;
    }
    if (isset($seoMetaDescription) && is_string($seoMetaDescription) && $seoMetaDescription !== '') {
        $metaDescription = $seoMetaDescription;
    }

    if (isset($seoMetaImage) && is_string($seoMetaImage) && $seoMetaImage !== '') {
        $seoMetaImage = seo_og_image_for_facebook($seoMetaImage);
        $metaImage = seo_absolute_url($seoMetaImage, $baseUrl);
        $probePath = preg_match('#^https?://#i', $seoMetaImage)
            ? null
            : ltrim($seoMetaImage, '/');
        if ($probePath !== null) {
            $imgSize = seo_probe_image_size($probePath);
            if ($imgSize !== null) {
                $metaImageWidth = $imgSize['width'];
                $metaImageHeight = $imgSize['height'];
            }
        }
    }
    if (isset($seoMetaImageAlt) && is_string($seoMetaImageAlt) && $seoMetaImageAlt !== '') {
        $metaImageAlt = $seoMetaImageAlt;
    }

    $requestUriNoFrag = strtok($requestUri, '#') ?: '/';
    if (!isset($linkCanonical)) {
        $linkCanonical = $baseUrl . $requestUriNoFrag;
    }
    $metaUrl = $linkCanonical;

    $pageSeoJsonLd = (isset($seoJsonLd) && is_string($seoJsonLd) && $seoJsonLd !== '') ? $seoJsonLd : '';
    if ($pageSeoJsonLd === '' && !empty($seoProductoJsonRow) && is_array($seoProductoJsonRow)) {
        require_once __DIR__ . '/models/producto_publico.php';
        try {
            $graph = producto_publico_schema_org_graph(
                $seoProductoJsonRow,
                $baseUrl,
                (string) ($webConfig['titulo_web'] ?? '')
            );
            $pageSeoJsonLd = seo_json_ld_encode($graph);
        } catch (Throwable $e) {
            $pageSeoJsonLd = '';
        }
    }
    $seoJsonLd = $pageSeoJsonLd;

    // --- FUNCIÑ?N DE CACHE BUSTING AUTOMÑTICO ---
    function autoVer($archivo) {
        if (preg_match('/^https?:\/\//i', $archivo)) {
            return $archivo;
        }

        $relativePath = ltrim($archivo, '/');
        $absolutePath = __DIR__ . '/' . $relativePath;
        $publicUrl = '/' . $relativePath;

        if (file_exists($absolutePath)) {
            return $publicUrl . '?v=' . filemtime($absolutePath);
        }
        return $publicUrl . '?v=' . time();
    }

    // Favicon configurado en admin o fallback del tema / logo
    require_once __DIR__ . '/includes/favicon_helper.php';
    $faviconMeta = favicon_resolve($webConfig, __DIR__);
    $faviconHref = $faviconMeta['href'];
    $faviconType = $faviconMeta['type'];
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />

  <title><?= htmlspecialchars($metaTitle, ENT_QUOTES, 'UTF-8') ?></title>
  <meta name="description" content="<?= htmlspecialchars($metaDescription, ENT_QUOTES, 'UTF-8') ?>" />
  <?php if (isset($metaRobots) && is_string($metaRobots) && $metaRobots !== ''): ?>
  <meta name="robots" content="<?= htmlspecialchars($metaRobots, ENT_QUOTES, 'UTF-8') ?>" />
  <?php endif; ?>

  <link rel="canonical" href="<?= htmlspecialchars($linkCanonical, ENT_QUOTES, 'UTF-8') ?>" />

  <meta property="og:title" content="<?= htmlspecialchars($metaTitle, ENT_QUOTES, 'UTF-8') ?>" />
  <meta property="og:description" content="<?= htmlspecialchars($metaDescription, ENT_QUOTES, 'UTF-8') ?>" />
  <meta property="og:image" content="<?= htmlspecialchars($metaImage, ENT_QUOTES, 'UTF-8') ?>" />
  <?php if (str_starts_with($metaImage, 'https://')): ?>
  <meta property="og:image:secure_url" content="<?= htmlspecialchars($metaImage, ENT_QUOTES, 'UTF-8') ?>" />
  <?php endif; ?>
  <?php
    $metaImageType = null;
    $metaImagePath = (string) (parse_url($metaImage, PHP_URL_PATH) ?: $metaImage);
    $metaImageExt = strtolower((string) pathinfo($metaImagePath, PATHINFO_EXTENSION));
    $metaImageType = match ($metaImageExt) {
        'webp' => 'image/webp',
        'jpg', 'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'gif' => 'image/gif',
        default => null,
    };
  ?>
  <?php if ($metaImageType !== null): ?>
  <meta property="og:image:type" content="<?= htmlspecialchars($metaImageType, ENT_QUOTES, 'UTF-8') ?>" />
  <?php endif; ?>
  <?php if (!empty($metaImageAlt)): ?>
  <meta property="og:image:alt" content="<?= htmlspecialchars($metaImageAlt, ENT_QUOTES, 'UTF-8') ?>" />
  <?php endif; ?>
  <?php if ($metaImageWidth !== null && $metaImageHeight !== null): ?>
  <meta property="og:image:width" content="<?= (int) $metaImageWidth ?>" />
  <meta property="og:image:height" content="<?= (int) $metaImageHeight ?>" />
  <?php endif; ?>
  <meta property="og:url" content="<?= htmlspecialchars($metaUrl, ENT_QUOTES, 'UTF-8') ?>" />
  <meta property="og:type" content="<?= htmlspecialchars($metaOgType, ENT_QUOTES, 'UTF-8') ?>" />
  <meta property="og:site_name" content="<?= htmlspecialchars($webConfig['titulo_web'] ?? '', ENT_QUOTES, 'UTF-8') ?>" />
  <meta property="og:locale" content="es_PE" />

  <meta name="twitter:card" content="summary_large_image" />
  <meta name="twitter:title" content="<?= htmlspecialchars($metaTitle, ENT_QUOTES, 'UTF-8') ?>" />
  <meta name="twitter:description" content="<?= htmlspecialchars($metaDescription, ENT_QUOTES, 'UTF-8') ?>" />
  <meta name="twitter:image" content="<?= htmlspecialchars($metaImage, ENT_QUOTES, 'UTF-8') ?>" />

  <?php if ($seoJsonLd !== ''): ?>
  <script type="application/ld+json"><?= $seoJsonLd ?></script>
  <?php endif; ?>

  <link rel="icon" href="<?= htmlspecialchars($faviconHref, ENT_QUOTES, 'UTF-8') ?>" type="<?= htmlspecialchars($faviconType, ENT_QUOTES, 'UTF-8') ?>">
  <link rel="shortcut icon" href="<?= htmlspecialchars($faviconHref, ENT_QUOTES, 'UTF-8') ?>">

  <?php
    require_once __DIR__ . '/includes/pwa_helper.php';
    $pwaActiva = pwa_esta_activa($webConfig);
    if ($pwaActiva):
        $pwaThemeColor = pwa_theme_color();
        $pwaAppTitle = pwa_short_name((string) ($webConfig['titulo_web'] ?? 'Directorio'));
        $pwaSplashUrl = pwa_splash_public_url($webConfig);
        pwa_ensure_static_icons($webConfig);
  ?>
  <link rel="manifest" href="<?= htmlspecialchars(autoVer('manifest.php'), ENT_QUOTES, 'UTF-8') ?>">
  <meta name="theme-color" content="<?= htmlspecialchars($pwaThemeColor, ENT_QUOTES, 'UTF-8') ?>">
  <meta name="mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="default">
  <meta name="apple-mobile-web-app-title" content="<?= htmlspecialchars($pwaAppTitle, ENT_QUOTES, 'UTF-8') ?>">
  <link rel="apple-touch-icon" href="<?= htmlspecialchars($faviconHref, ENT_QUOTES, 'UTF-8') ?>">
  <link rel="icon" sizes="32x32" href="<?= htmlspecialchars($faviconHref, ENT_QUOTES, 'UTF-8') ?>" type="<?= htmlspecialchars($faviconType, ENT_QUOTES, 'UTF-8') ?>">
  <link rel="icon" sizes="192x192" href="<?= htmlspecialchars($faviconHref, ENT_QUOTES, 'UTF-8') ?>" type="<?= htmlspecialchars($faviconType, ENT_QUOTES, 'UTF-8') ?>">
  <link rel="stylesheet" href="<?= autoVer('themes/'.THEME_NAME.'/styles/pwa.css') ?>">
  <?php if (!empty($pwaSplashUrl)): ?>
  <link rel="preload" as="image" href="<?= htmlspecialchars($pwaSplashUrl, ENT_QUOTES, 'UTF-8') ?>" fetchpriority="high">
  <link rel="apple-touch-startup-image" href="<?= htmlspecialchars($pwaSplashUrl, ENT_QUOTES, 'UTF-8') ?>">
  <style id="pwa-splash-critical">
    html.pwa-splash-active,
    html.pwa-splash-active body {
      overflow: hidden !important;
      height: 100%;
      background: #000;
    }
    html.pwa-splash-active body > *:not(#pwa-splash-screen) {
      visibility: hidden !important;
    }
    html.pwa-splash-active #pwa-splash-screen {
      display: flex !important;
      opacity: 1;
    }
  </style>
  <script>
    (function () {
      try {
        if (sessionStorage.getItem('pwa_splash_shown_v1') === '1') return;
      } catch (e) { return; }
      var standalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
      if (standalone) {
        document.documentElement.classList.add('pwa-splash-active');
      }
    })();
  </script>
  <?php endif; ?>
  <script src="<?= autoVer('js/pwa.js') ?>" defer></script>
  <?php endif; ?>

  <?php
    require_once __DIR__ . '/includes/preload_helper.php';

    /** Montserrat + Quicksand: tipografía directorio chincha.pe */
    $gfFamilies = 'family=Montserrat:wght@400;500;600;700;800&family=Quicksand:wght@300;400;500;600;700&display=swap';
    $gfCssUrl = 'https://fonts.googleapis.com/css2?' . $gfFamilies;

    $fondoPublic = preload_fondo_public_url($webConfig);
  ?>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="preconnect" href="https://cdnjs.cloudflare.com">
  <link rel="preconnect" href="https://cdn.jsdelivr.net">
  <link rel="preload" as="style" href="<?= htmlspecialchars($gfCssUrl, ENT_QUOTES, 'UTF-8') ?>">
  <link href="<?= htmlspecialchars($gfCssUrl, ENT_QUOTES, 'UTF-8') ?>" rel="stylesheet">

  <?php if (!empty($pagePreloads) && is_array($pagePreloads)): ?>
  <?php foreach ($pagePreloads as $preloadItem): ?>
  <?php if (!empty($preloadItem['href']) && !empty($preloadItem['as'])): ?>
  <link <?= preload_link_attrs($preloadItem) ?>>
  <?php endif; ?>
  <?php endforeach; ?>
  <?php endif; ?>

  <link rel="stylesheet" href="<?= autoVer('themes/'.THEME_NAME.'/styles/styles.css') ?>">
  <link rel="stylesheet" href="<?= autoVer('themes/'.THEME_NAME.'/styles/grogin-tokens.css') ?>">
  <link rel="stylesheet" href="<?= autoVer('themes/'.THEME_NAME.'/styles/directorio-tokens.css') ?>">
  <link rel="stylesheet" href="<?= autoVer('themes/'.THEME_NAME.'/styles/directorio-layout.css') ?>">
  <link rel="stylesheet" href="<?= autoVer('themes/'.THEME_NAME.'/styles/grogin-components.css') ?>">
  <link rel="stylesheet" href="<?= autoVer('themes/'.THEME_NAME.'/styles/site-background.css') ?>">
  <style>:root { --site-bg-image: url('<?= htmlspecialchars($fondoPublic, ENT_QUOTES, 'UTF-8') ?>'); }</style>
  <link rel="stylesheet" href="<?= autoVer('themes/'.THEME_NAME.'/styles/header.css') ?>">
  <link rel="stylesheet" href="<?= autoVer('themes/'.THEME_NAME.'/styles/afiliado-qr.css') ?>">
  <link rel="stylesheet" href="<?= autoVer('themes/'.THEME_NAME.'/styles/footer.css') ?>">
  <link rel="stylesheet" href="<?= autoVer('themes/'.THEME_NAME.'/styles/consentimiento-terceros.css') ?>">
  <link rel="stylesheet" href="<?= autoVer('themes/'.THEME_NAME.'/styles/responsive.css') ?>">
  <link rel="stylesheet" href="<?= autoVer('themes/'.THEME_NAME.'/styles/panel_usuario.css') ?>">
  <link rel="stylesheet" href="<?= autoVer('admin/includes/pagination_admin.css') ?>">

  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />

  <meta name="csrf-token" content="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
  <script>
    window.userIsLoggedIn = <?= isset($_SESSION['usuario']) ? 'true' : 'false' ?>;
    window.CSRF_TOKEN = <?= json_encode($_SESSION['csrf_token'] ?? '') ?>;
    window.PUB_REPORTES_ACTIVO = <?= !empty($webConfig['pub_reportes_activo']) ? 'true' : 'false' ?>;
  </script>

  <?php if (isset($pageStyles) && is_array($pageStyles)): ?>
    <?php foreach ($pageStyles as $css): ?>
        <link rel="stylesheet" href="<?= preg_match('/^https?:\/\//i', $css) ? $css : autoVer($css) ?>">
    <?php endforeach; ?>
  <?php endif; ?>

</head>
