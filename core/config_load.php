<?php
// core/config_load.php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/../includes/cache_helper.php';

function obtenerConfiguracion() {
    // Declaramos $pdo como global para poder usar la conexión creada en db.php
    global $pdo;

    // Valores por defecto (Fallback) por si falla la base de datos o la tabla está vacía
    $defaultConfig = [
        'titulo_web' => 'TITULO SISTEMA WEB',
        'descripcion_web' => 'DESCRIPCION SISTEMA WEB',
        'url_web' => '',
        'url_logo' => 'img/logo.png',
        'url_favicon' => null,
        'pwa_activo' => 1,
        'url_pwa_icon' => null,
        'url_pwa_splash' => null,
        'pwa_assets_updated_at' => null,
        'url_fondo_web' => 'img/fondo/fondo.webp',
        'fondo_updated_at' => null,
        'theme' => 'elonperu',
        'link_facebook' => '#',
        'link_instagram' => '#',
        'link_tiktok' => '#',
        'link_youtube' => '',
        'Whatsapp_Central' => '000000000',
        'correo_admin_notificaciones' => '',
        'id_giro' => null,
        'modo_sistema' => 'produccion',
        'fecha_hora_lanzamiento' => null,
        'smtp_activo' => 0,
        'smtp_host' => '',
        'smtp_puerto' => 587,
        'smtp_encriptacion' => 'tls',
        'smtp_usuario' => '',
        'smtp_clave' => '',
        'smtp_from_email' => '',
        'smtp_from_nombre' => '',
        'smtp_reply_to' => '',
        'privacidad_razon_social' => '',
        'privacidad_ruc' => '',
        'privacidad_domicilio' => '',
        'privacidad_distrito' => '',
        'privacidad_provincia' => '',
        'privacidad_departamento' => '',
        'privacidad_correo_arco' => '',
        'privacidad_telefono_arco' => '',
        'privacidad_plazo_arco_dias' => 10,
        'privacidad_encargados' => '',
        'privacidad_transferencias' => '',
    ];

    // Si la conexión falló en db.php (aunque allá tiene un exit), retornamos default por seguridad
    if (!isset($pdo)) {
        return $defaultConfig;
    }

    try {
        $config = cache_remember('config_web:v1', 300, static function () use ($pdo, $defaultConfig): array {
            $sql = 'SELECT * FROM configuracion LIMIT 1';
            $stmt = $pdo->query($sql);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($result) {
                return array_merge($defaultConfig, $result);
            }

            return $defaultConfig;
        });

        if (!defined('THEME_NAME')) {
            $allowed_theme = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) ($config['theme'] ?? ''));
            define('THEME_NAME', $allowed_theme !== '' ? $allowed_theme : 'tienda');
        }

        return $config;
    } catch (PDOException $e) {
        error_log('Error cargando configuración: ' . $e->getMessage());
        return $defaultConfig;
    }
}

$webConfig = obtenerConfiguracion();

require_once __DIR__ . '/../includes/maps_helper.php';
require_once __DIR__ . '/../includes/url_helper.php';

require_once __DIR__ . '/../includes/sistema_estado_helper.php';
sistema_estado_aplicar_portada_publica($webConfig);

if (!defined('THEME_NAME')) {
    $themeRaw = $webConfig['theme'] ?? 'elonperu';
    $allowed_theme = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $themeRaw);
    define('THEME_NAME', $allowed_theme !== '' ? $allowed_theme : 'elonperu');
}

// ==========================================
// 2. MENÚ DINÁMICO (AGREGADO)
// ==========================================
$menuItems = [];
try {
    $menuItems = cache_remember('menus_portal_activos:v1', 300, static function () use ($pdo): array {
        $stmtMenu = $pdo->prepare("SELECT * FROM menus_portal WHERE estado = 'activo' ORDER BY orden ASC");
        $stmtMenu->execute();

        return $stmtMenu->fetchAll(PDO::FETCH_ASSOC);
    });
    if (!is_array($menuItems)) {
        $menuItems = [];
    }
    foreach ($menuItems as &$menuRow) {
        if (!empty($menuRow['url'])) {
            $menuRow['url'] = site_url((string) $menuRow['url']);
        }
    }
    unset($menuRow);
} catch (Exception $e) {
    // Si la tabla no existe o hay error, no rompemos la página, solo queda vacío el menú
    error_log("Error cargando menú: " . $e->getMessage());
}
?>
