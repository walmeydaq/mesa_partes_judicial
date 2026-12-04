<?php
declare(strict_types=1);

/**
 * Página de aterrizaje HTTP 404: enlace inexistente + promoción de Comunidad.
 */

/**
 * @param array{
 *   mensaje?: string,
 *   detalle?: string,
 *   titulo_seo?: string
 * } $opts
 */
function pagina_404_mostrar(array $opts = []): never
{
    global $pdo, $webConfig;

    if (!isset($webConfig) || !is_array($webConfig)) {
        require_once dirname(__DIR__) . '/core/config_load.php';
    }
    if (!isset($pdo) || !($pdo instanceof PDO)) {
        require_once dirname(__DIR__) . '/core/db.php';
    }

    require_once __DIR__ . '/security_helper.php';
    require_once __DIR__ . '/comunidad_helper.php';

    if (session_status() !== PHP_SESSION_ACTIVE) {
        security_session_start();
    }

    if (!headers_sent()) {
        http_response_code(404);
        header('Cache-Control: no-store, no-cache, must-revalidate, private');
        header('X-Robots-Tag: noindex, nofollow');
    }

    $tituloWeb = (string) ($webConfig['titulo_web'] ?? 'Chincha.pe');
    $mensaje = trim((string) ($opts['mensaje'] ?? ''));
    if ($mensaje === '') {
        $mensaje = 'Este enlace no existe o ya no está disponible.';
    }
    $detalle = trim((string) ($opts['detalle'] ?? ''));
    if ($detalle === '') {
        $detalle = 'Puede que el enlace esté mal escrito, haya caducado o el contenido se haya retirado. Mientras tanto, te invitamos a conocer la Comunidad de ' . $tituloWeb . '.';
    }

    $seoMetaTitle = trim((string) ($opts['titulo_seo'] ?? ''));
    if ($seoMetaTitle === '') {
        $seoMetaTitle = 'Enlace no encontrado | ' . $tituloWeb;
    } elseif (!str_contains($seoMetaTitle, '|')) {
        $seoMetaTitle .= ' | ' . $tituloWeb;
    }
    $seoMetaDescription = 'El enlace solicitado no está disponible. Descubre la Comunidad de ' . $tituloWeb . ': publica, participa en sorteos y apoya el directorio local.';
    $metaRobots = 'noindex, nofollow';
    $linkCanonical = site_url('404');
    $currentPage = 'pagina_404';

    $comuCfg = comunidad_config($pdo);
    $comuPrecio = (float) $comuCfg['precio_anual'];
    $comuPrecioMensual = (float) $comuCfg['precio_mensual'];
    $comuBeneficios = comunidad_beneficios_lista($pdo);
    $comuMiembros = comunidad_contar_miembros_activos($pdo);

    $idUsuario = 0;
    if (!empty($_SESSION['usuario']['id'])) {
        $idUsuario = (int) $_SESSION['usuario']['id'];
    } elseif (!empty($_SESSION['usuario']['id_usuario'])) {
        $idUsuario = (int) $_SESSION['usuario']['id_usuario'];
    }
    $comuEstado = $idUsuario > 0 ? comunidad_estado_usuario($pdo, $idUsuario) : null;
    $comuEsMiembro = $idUsuario > 0 && comunidad_es_miembro_activo($pdo, $idUsuario);
    $comuUnido = is_array($comuEstado) && !empty($comuEstado['tiene']);

    $rutaSolicitada = trim((string) ($opts['ruta'] ?? ''));
    if ($rutaSolicitada === '') {
        $redirUrl = (string) ($_SERVER['REDIRECT_URL'] ?? '');
        $requestUri = (string) ($_SERVER['REQUEST_URI'] ?? '');
        $candidata = $redirUrl !== '' ? $redirUrl : $requestUri;
        $candidata = strtok($candidata, '?') ?: '';
        if ($candidata !== '' && $candidata !== '/' && !preg_match('#/(?:404\.php|404)/?$#i', $candidata)) {
            $rutaSolicitada = $candidata;
        }
    }

    $pageStyles = [
        'themes/' . THEME_NAME . '/styles/comunidad.css',
        'themes/' . THEME_NAME . '/styles/pagina-404.css',
    ];

    include dirname(__DIR__) . '/themes/' . THEME_NAME . '/header.php';
    include dirname(__DIR__) . '/themes/' . THEME_NAME . '/pages/404.php';
    include dirname(__DIR__) . '/themes/' . THEME_NAME . '/footer.php';
    exit;
}
