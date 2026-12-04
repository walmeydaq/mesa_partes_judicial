<?php
declare(strict_types=1);
require_once __DIR__ . '/../../../includes/api_bootstrap.php';
admin_api_bootstrap(array (
  'auth' => 'admin',
));
require_once __DIR__ . '/../../../../includes/image_upload_helper.php';
require_once __DIR__ . '/../../../../includes/favicon_helper.php';
require_once __DIR__ . '/../../../../includes/pwa_helper.php';
require_once __DIR__ . '/../../../../includes/pwa_upload_helper.php';
require_once __DIR__ . '/../../../../includes/cache_helper.php';
require_once __DIR__ . '/../../../../includes/mail_helper.php';
require_once __DIR__ . '/../../../../includes/privacidad_responsable_helper.php';
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? $_POST['action'] ?? 'get';

function validarIdGiro(PDO $pdo, int $idGiro): bool
{
    if ($idGiro <= 0) {
        return false;
    }
    $stmt = $pdo->prepare('SELECT 1 FROM giros WHERE id_giro = ? LIMIT 1');
    $stmt->execute([$idGiro]);
    return (bool) $stmt->fetchColumn();
}

function normalizarModoSistema(string $modo): string
{
    $permitidos = ['produccion', 'mantenimiento', 'lanzamiento'];
    return in_array($modo, $permitidos, true) ? $modo : 'produccion';
}

/** Convierte datetime-local o texto BD a Y-m-d H:i:s (Lima) o null. */
function parsearFechaHoraLanzamiento(?string $valor): ?string
{
    $valor = trim((string) $valor);
    if ($valor === '') {
        return null;
    }
    $valor = str_replace('T', ' ', $valor);
    $dt = DateTime::createFromFormat('Y-m-d H:i', $valor, new DateTimeZone('America/Lima'))
        ?: DateTime::createFromFormat('Y-m-d H:i:s', $valor, new DateTimeZone('America/Lima'));
    if (!$dt) {
        try {
            $dt = new DateTime($valor, new DateTimeZone('America/Lima'));
        } catch (Exception $e) {
            return null;
        }
    }
    return $dt->format('Y-m-d H:i:s');
}

/** Para input datetime-local: Y-m-d\TH:i */
function fechaLanzamientoParaInput(?string $dbValor): string
{
    $dbValor = trim((string) $dbValor);
    if ($dbValor === '') {
        return '';
    }
    try {
        $dt = new DateTime($dbValor, new DateTimeZone('America/Lima'));
        return $dt->format('Y-m-d\TH:i');
    } catch (Exception $e) {
        return '';
    }
}

function configImagenPreviewUrl(?string $path, string $projectRoot): string
{
    $path = trim((string) $path);
    if ($path === '') {
        return '';
    }
    $rel = ltrim(str_replace('\\', '/', $path), '/');
    $fs = $projectRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
    $url = '/' . $rel;
    if (is_file($fs)) {
        $url .= '?v=' . filemtime($fs);
    }
    return $url;
}

/** Solo dígitos; vacío → null. */
function normalizarNumeroPago(?string $valor): ?string
{
    $digits = preg_replace('/\D+/', '', trim((string) $valor));
    if ($digits === null || $digits === '') {
        return null;
    }
    if (strlen($digits) > 20) {
        throw new InvalidArgumentException('El número de pago no puede superar 20 dígitos.');
    }
    return $digits;
}

function configuracionProcesarQr(
    array $file,
    string $fileName,
    string $projectRoot
): array {
    return image_upload_procesar_webp_fijo(
        $file,
        'img/configuracion',
        $fileName,
        800,
        2 * 1024 * 1024,
        $projectRoot
    );
}

try {
    $projectRoot = dirname(__DIR__, 4);

    if ($method === 'GET' && $action === 'get') {
        $stmt = $pdo->query('SELECT * FROM configuracion WHERE id = 1');
        $config = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        $urlFondo = trim((string) ($config['url_fondo_web'] ?? 'img/fondo/fondo.webp'));
        if ($urlFondo === '') {
            $urlFondo = 'img/fondo/fondo.webp';
        }
        $config['url_fondo_web'] = $urlFondo;
        $fondoFs = $projectRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, ltrim($urlFondo, '/'));
        if (!is_file($fondoFs) && is_file($projectRoot . '/img/background.png')) {
            $urlFondo = 'img/background.png';
            $fondoFs = $projectRoot . '/img/background.png';
        }
        $fondoPreview = '/' . ltrim(str_replace('\\', '/', $urlFondo), '/');
        if (is_file($fondoFs)) {
            $fondoPreview .= '?v=' . filemtime($fondoFs);
        } elseif (!empty($config['fondo_updated_at'])) {
            $fondoPreview .= '?v=' . (int) $config['fondo_updated_at'];
        }
        $config['fondo_preview'] = $fondoPreview;
        $config['modo_sistema'] = normalizarModoSistema((string) ($config['modo_sistema'] ?? 'produccion'));
        $config['fecha_hora_lanzamiento_input'] = fechaLanzamientoParaInput($config['fecha_hora_lanzamiento'] ?? null);
        $config['qr_yape_preview'] = configImagenPreviewUrl($config['qr_yape'] ?? null, $projectRoot);
        $config['qr_plin_preview'] = configImagenPreviewUrl($config['qr_plin'] ?? null, $projectRoot);
        $config['favicon_preview'] = favicon_preview_url($config['url_favicon'] ?? null, $projectRoot);
        $config['pwa_icon_preview'] = configImagenPreviewUrl($config['url_pwa_icon'] ?? null, $projectRoot);
        $config['pwa_splash_preview'] = configImagenPreviewUrl($config['url_pwa_splash'] ?? null, $projectRoot);
        $config['smtp_activo'] = (int) ($config['smtp_activo'] ?? 0);
        $config['smtp_puerto'] = (int) ($config['smtp_puerto'] ?? 587);
        $config['smtp_encriptacion'] = mail_normalizar_encriptacion((string) ($config['smtp_encriptacion'] ?? 'tls'));
        unset($config['smtp_clave'], $config['smtp_usuario']);
        $giros = $pdo->query('SELECT id_giro, nombre FROM giros ORDER BY nombre ASC')->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['ok' => true, 'config' => $config, 'giros' => $giros]);
        exit;
    }

    if ($method === 'POST' && $action === 'save') {
        $titulo = trim($_POST['titulo_web'] ?? '');
        $descripcion = trim($_POST['descripcion_web'] ?? '');
        $urlWeb = trim((string) ($_POST['url_web'] ?? ''));
        $whatsapp = trim($_POST['Whatsapp_Central'] ?? '');
        $correoAdminNotificaciones = strtolower(trim((string) ($_POST['correo_admin_notificaciones'] ?? '')));
        $fb = trim($_POST['link_facebook'] ?? '');
        $ig = trim($_POST['link_instagram'] ?? '');
        $tk = trim($_POST['link_tiktok'] ?? '');
        $yt = trim($_POST['link_youtube'] ?? '');
        $linkX = trim($_POST['link_x'] ?? '');
        $modo_sistema = normalizarModoSistema((string) ($_POST['modo_sistema'] ?? 'produccion'));
        $fechaLanzamiento = parsearFechaHoraLanzamiento($_POST['fecha_hora_lanzamiento'] ?? null);
        $idGiro = (int) ($_POST['id_giro'] ?? 0);

        if ($titulo === '') {
            echo json_encode(['ok' => false, 'msg' => 'El título de la web es obligatorio.']);
            exit;
        }

        if ($urlWeb === '' || !preg_match('#^https?://#i', $urlWeb)) {
            echo json_encode(['ok' => false, 'msg' => 'Indica la URL canónica del sitio (https://tudominio.pe).']);
            exit;
        }

        if ($correoAdminNotificaciones !== '' && !filter_var($correoAdminNotificaciones, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['ok' => false, 'msg' => 'El correo de administración no es válido.']);
            exit;
        }

        require_once __DIR__ . '/../../../../includes/seo_helper.php';
        $urlWebNorm = seo_normalizar_base_url($urlWeb);
        if ($urlWebNorm === '') {
            echo json_encode(['ok' => false, 'msg' => 'La URL canónica del sitio no es válida.']);
            exit;
        }
        $urlWeb = $urlWebNorm;

        if (!validarIdGiro($pdo, $idGiro)) {
            echo json_encode(['ok' => false, 'msg' => 'Seleccione un giro de negocio válido.']);
            exit;
        }

        if ($modo_sistema === 'lanzamiento' && $fechaLanzamiento === null) {
            echo json_encode(['ok' => false, 'msg' => 'Indique la fecha y hora de lanzamiento para el modo pre-lanzamiento.']);
            exit;
        }

        try {
            $numeroYape = normalizarNumeroPago($_POST['numero_yape'] ?? null);
            $numeroPlin = normalizarNumeroPago($_POST['numero_plin'] ?? null);
        } catch (InvalidArgumentException $e) {
            echo json_encode(['ok' => false, 'msg' => $e->getMessage()]);
            exit;
        }

        $privRazon = trim((string) ($_POST['privacidad_razon_social'] ?? ''));
        $privRuc = privacidad_normalizar_ruc($_POST['privacidad_ruc'] ?? '');
        $privDomicilio = trim((string) ($_POST['privacidad_domicilio'] ?? ''));
        $privDistrito = trim((string) ($_POST['privacidad_distrito'] ?? ''));
        $privProvincia = trim((string) ($_POST['privacidad_provincia'] ?? ''));
        $privDepartamento = trim((string) ($_POST['privacidad_departamento'] ?? ''));
        $privCorreoArco = trim((string) ($_POST['privacidad_correo_arco'] ?? ''));
        $privTelefonoArco = trim((string) ($_POST['privacidad_telefono_arco'] ?? ''));
        $privPlazoArco = privacidad_normalizar_plazo_arco($_POST['privacidad_plazo_arco_dias'] ?? 10);
        $privEncargados = trim((string) ($_POST['privacidad_encargados'] ?? ''));
        $privTransferencias = trim((string) ($_POST['privacidad_transferencias'] ?? ''));

        if ($privRuc !== '' && strlen($privRuc) !== 11) {
            echo json_encode(['ok' => false, 'msg' => 'El RUC del responsable debe tener 11 dígitos.']);
            exit;
        }
        if ($privCorreoArco !== '' && !filter_var($privCorreoArco, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['ok' => false, 'msg' => 'El correo ARCO no es válido.']);
            exit;
        }

        $smtpActivo = isset($_POST['smtp_activo']) && (string) $_POST['smtp_activo'] === '1' ? 1 : 0;
        $smtpHost = trim((string) ($_POST['smtp_host'] ?? ''));
        $smtpPuerto = (int) ($_POST['smtp_puerto'] ?? 587);
        if ($smtpPuerto <= 0 || $smtpPuerto > 65535) {
            $smtpPuerto = 587;
        }
        $smtpEncriptacion = mail_normalizar_encriptacion((string) ($_POST['smtp_encriptacion'] ?? 'tls'));
        $smtpFromEmail = trim((string) ($_POST['smtp_from_email'] ?? ''));
        $smtpFromNombre = trim((string) ($_POST['smtp_from_nombre'] ?? ''));
        $smtpReplyTo = trim((string) ($_POST['smtp_reply_to'] ?? ''));

        if ($smtpFromEmail !== '' && !filter_var($smtpFromEmail, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['ok' => false, 'msg' => 'El correo remitente (From) no es válido.']);
            exit;
        }
        if ($smtpReplyTo !== '' && !filter_var($smtpReplyTo, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['ok' => false, 'msg' => 'El correo Reply-To no es válido.']);
            exit;
        }

        $urlLogo = $_POST['url_logo_actual'] ?? 'img/logo.png';
        $urlFavicon = trim((string) ($_POST['url_favicon_actual'] ?? ''));
        $urlFondo = trim((string) ($_POST['url_fondo_actual'] ?? 'img/fondo/fondo.webp'));
        if ($urlFondo === '') {
            $urlFondo = 'img/fondo/fondo.webp';
        }
        $fondoUpdatedAt = (int) ($_POST['fondo_updated_at'] ?? 0);
        $qrYape = trim((string) ($_POST['qr_yape_actual'] ?? ''));
        $qrPlin = trim((string) ($_POST['qr_plin_actual'] ?? ''));
        $pwaActivo = isset($_POST['pwa_activo']) && (string) $_POST['pwa_activo'] === '1' ? 1 : 0;
        $urlPwaIcon = trim((string) ($_POST['url_pwa_icon_actual'] ?? ''));
        $urlPwaSplash = trim((string) ($_POST['url_pwa_splash_actual'] ?? ''));
        $pwaAssetsUpdatedAt = (int) ($_POST['pwa_assets_updated_at'] ?? 0);

        if (!empty($_FILES['fondo_web']['name'])) {
            $resFondo = image_upload_procesar_webp_fijo(
                $_FILES['fondo_web'],
                'img/fondo',
                'fondo.webp',
                2560,
                8 * 1024 * 1024,
                $projectRoot
            );
            if (!$resFondo['ok']) {
                echo json_encode(['ok' => false, 'msg' => $resFondo['msg']]);
                exit;
            }
            $urlFondo = $resFondo['db_url'] ?? 'img/fondo/fondo.webp';
            $fondoUpdatedAt = time();
        }

        if (!empty($_FILES['qr_yape']['name'])) {
            $resQrYape = configuracionProcesarQr($_FILES['qr_yape'], 'qr_yape.webp', $projectRoot);
            if (!$resQrYape['ok']) {
                echo json_encode(['ok' => false, 'msg' => $resQrYape['msg']]);
                exit;
            }
            $qrYape = $resQrYape['db_url'] ?? 'img/configuracion/qr_yape.webp';
        }

        if (!empty($_FILES['qr_plin']['name'])) {
            $resQrPlin = configuracionProcesarQr($_FILES['qr_plin'], 'qr_plin.webp', $projectRoot);
            if (!$resQrPlin['ok']) {
                echo json_encode(['ok' => false, 'msg' => $resQrPlin['msg']]);
                exit;
            }
            $qrPlin = $resQrPlin['db_url'] ?? 'img/configuracion/qr_plin.webp';
        }

        if (!empty($_FILES['logo']['name'])) {
            $resLogo = image_upload_procesar(
                $_FILES['logo'],
                'img',
                'logo_',
                512,
                2 * 1024 * 1024,
                $projectRoot
            );
            if (!$resLogo['ok']) {
                echo json_encode(['ok' => false, 'msg' => $resLogo['msg']]);
                exit;
            }
            $urlLogo = $resLogo['db_url'] ?? 'img/logo.png';
        }

        if (!empty($_FILES['favicon_web']['name'])) {
            $resFavicon = favicon_upload_procesar($_FILES['favicon_web'], $projectRoot);
            if (!$resFavicon['ok']) {
                echo json_encode(['ok' => false, 'msg' => $resFavicon['msg']]);
                exit;
            }
            $urlFavicon = $resFavicon['db_url'] ?? '';
        }

        if (!empty($_FILES['pwa_icon']['name'])) {
            $result = pwa_process_icon_upload($_FILES['pwa_icon']);
            if (!$result['ok']) {
                echo json_encode(['ok' => false, 'msg' => $result['msg'] ?? 'Error al subir icono PWA']);
                exit;
            }
            if ($urlPwaIcon !== '' && $urlPwaIcon !== ($result['path'] ?? '')) {
                pwa_delete_stored_file($urlPwaIcon);
            }
            $urlPwaIcon = (string) ($result['path'] ?? '');
            $pwaAssetsUpdatedAt = time();
        }

        if (!empty($_FILES['pwa_splash']['name'])) {
            $result = pwa_process_splash_upload($_FILES['pwa_splash']);
            if (!$result['ok']) {
                echo json_encode(['ok' => false, 'msg' => $result['msg'] ?? 'Error al subir imagen de bienvenida']);
                exit;
            }
            if ($urlPwaSplash !== '' && $urlPwaSplash !== ($result['path'] ?? '')) {
                pwa_delete_stored_file($urlPwaSplash);
            }
            $urlPwaSplash = (string) ($result['path'] ?? '');
            $pwaAssetsUpdatedAt = time();
        }

        $sql = 'UPDATE configuracion SET
                titulo_web = ?,
                descripcion_web = ?,
                url_web = ?,
                url_logo = ?,
                url_favicon = ?,
                pwa_activo = ?,
                url_pwa_icon = ?,
                url_pwa_splash = ?,
                pwa_assets_updated_at = ?,
                url_fondo_web = ?,
                fondo_updated_at = ?,
                link_facebook = ?,
                link_instagram = ?,
                link_tiktok = ?,
                link_youtube = ?,
                link_x = ?,
                Whatsapp_Central = ?,
                correo_admin_notificaciones = ?,
                modo_sistema = ?,
                fecha_hora_lanzamiento = ?,
                id_giro = ?,
                qr_yape = ?,
                qr_plin = ?,
                numero_yape = ?,
                numero_plin = ?,
                privacidad_razon_social = ?,
                privacidad_ruc = ?,
                privacidad_domicilio = ?,
                privacidad_distrito = ?,
                privacidad_provincia = ?,
                privacidad_departamento = ?,
                privacidad_correo_arco = ?,
                privacidad_telefono_arco = ?,
                privacidad_plazo_arco_dias = ?,
                privacidad_encargados = ?,
                privacidad_transferencias = ?,
                smtp_activo = ?,
                smtp_host = ?,
                smtp_puerto = ?,
                smtp_encriptacion = ?,
                smtp_from_email = ?,
                smtp_from_nombre = ?,
                smtp_reply_to = ?';

        $params = [
            $titulo, $descripcion, $urlWeb, $urlLogo, $urlFavicon !== '' ? $urlFavicon : null,
            $pwaActivo,
            $urlPwaIcon !== '' ? $urlPwaIcon : null,
            $urlPwaSplash !== '' ? $urlPwaSplash : null,
            $pwaAssetsUpdatedAt > 0 ? $pwaAssetsUpdatedAt : null,
            $urlFondo,
            $fondoUpdatedAt > 0 ? $fondoUpdatedAt : null,
            $fb, $ig, $tk, $yt, $linkX, $whatsapp,
            $correoAdminNotificaciones !== '' ? $correoAdminNotificaciones : null,
            $modo_sistema, $fechaLanzamiento, $idGiro,
            $qrYape !== '' ? $qrYape : null,
            $qrPlin !== '' ? $qrPlin : null,
            $numeroYape,
            $numeroPlin,
            $privRazon !== '' ? $privRazon : null,
            $privRuc !== '' ? $privRuc : null,
            $privDomicilio !== '' ? $privDomicilio : null,
            $privDistrito !== '' ? $privDistrito : null,
            $privProvincia !== '' ? $privProvincia : null,
            $privDepartamento !== '' ? $privDepartamento : null,
            $privCorreoArco !== '' ? $privCorreoArco : null,
            $privTelefonoArco !== '' ? $privTelefonoArco : null,
            $privPlazoArco,
            $privEncargados !== '' ? $privEncargados : null,
            $privTransferencias !== '' ? $privTransferencias : null,
            $smtpActivo,
            $smtpHost !== '' ? $smtpHost : null,
            $smtpPuerto,
            $smtpEncriptacion,
            $smtpFromEmail !== '' ? $smtpFromEmail : null,
            $smtpFromNombre !== '' ? $smtpFromNombre : null,
            $smtpReplyTo !== '' ? $smtpReplyTo : null,
        ];

        $sql .= ' WHERE id = 1';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        $fondoPublic = '/' . ltrim(str_replace('\\', '/', $urlFondo), '/');
        $fondoFs = $projectRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, ltrim($urlFondo, '/'));
        if (is_file($fondoFs)) {
            $fondoPublic .= '?v=' . filemtime($fondoFs);
        } elseif ($fondoUpdatedAt > 0) {
            $fondoPublic .= '?v=' . $fondoUpdatedAt;
        }

        cache_invalidate_config();

        echo json_encode([
            'ok' => true,
            'msg' => 'Configuración actualizada correctamente',
            'url_fondo_web' => $urlFondo,
            'fondo_preview' => $fondoPublic,
            'fondo_updated_at' => $fondoUpdatedAt,
            'qr_yape' => $qrYape,
            'qr_plin' => $qrPlin,
            'qr_yape_preview' => configImagenPreviewUrl($qrYape, $projectRoot),
            'qr_plin_preview' => configImagenPreviewUrl($qrPlin, $projectRoot),
            'url_favicon' => $urlFavicon,
            'favicon_preview' => favicon_preview_url($urlFavicon, $projectRoot),
            'pwa_activo' => $pwaActivo,
            'url_pwa_icon' => $urlPwaIcon,
            'url_pwa_splash' => $urlPwaSplash,
            'pwa_assets_updated_at' => $pwaAssetsUpdatedAt,
            'pwa_icon_preview' => configImagenPreviewUrl($urlPwaIcon, $projectRoot),
            'pwa_splash_preview' => configImagenPreviewUrl($urlPwaSplash, $projectRoot),
        ]);
        exit;
    }

    if ($method === 'POST' && $action === 'test_email') {
        $to = trim((string) ($_POST['to'] ?? ''));
        $asunto = trim((string) ($_POST['asunto'] ?? ''));
        $mensaje = trim((string) ($_POST['mensaje'] ?? ''));

        if ($asunto === '') {
            $asunto = 'Prueba de correo SMTP';
        }
        if ($mensaje === '') {
            $mensaje = 'Este es un correo de prueba desde la configuración SMTP del panel admin.';
        }

        $stmt = $pdo->query('SELECT * FROM configuracion WHERE id = 1 LIMIT 1');
        $cfgRow = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        $resultado = mail_enviar($to, $asunto, nl2br(htmlspecialchars($mensaje, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')), null, $cfgRow, true);
        echo json_encode($resultado);
        exit;
    }

    if ($method === 'GET' && $action === 'mail_log_get') {
        $data = mail_log_leer(200000);
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($method === 'POST' && $action === 'mail_log_clear') {
        $data = mail_log_borrar();
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($method === 'GET' && $action === 'mantenimiento_conteo') {
        require_once __DIR__ . '/mantenimiento_dominios.php';

        $dominios = [];
        foreach (mantenimiento_dominios() as $clave => $cfg) {
            $countTabla = (string) ($cfg['count_tabla'] ?? '');
            if ($countTabla === '' && !empty($cfg['tablas'])) {
                $countTabla = (string) end($cfg['tablas']);
            }

            $conteo = null;
            if ($countTabla !== '' && mantenimiento_tabla_existe($pdo, $countTabla)) {
                $sqlCount = 'SELECT COUNT(*) FROM `' . $countTabla . '`';
                if (!empty($cfg['count_where'])) {
                    $sqlCount .= ' WHERE ' . $cfg['count_where'];
                }
                $conteo = (int) $pdo->query($sqlCount)->fetchColumn();
            }

            $dominios[] = [
                'clave' => $clave,
                'label' => (string) ($cfg['label'] ?? $clave),
                'conteo' => $conteo,
                'reinicia_ai' => (bool) ($cfg['reinicia_ai'] ?? false),
                'nota' => (string) ($cfg['nota'] ?? ''),
            ];
        }

        echo json_encode(['ok' => true, 'dominios' => $dominios]);
        exit;
    }

    if ($method === 'POST' && $action === 'mantenimiento_limpiar') {
        require_once __DIR__ . '/mantenimiento_dominios.php';

        if (trim((string) ($_POST['confirmacion'] ?? '')) !== 'BORRAR') {
            echo json_encode(['ok' => false, 'msg' => 'Confirmación incorrecta. No se borró nada.']);
            exit;
        }

        $clave = (string) ($_POST['dominio'] ?? '');
        $mapa = mantenimiento_dominios();
        if (!isset($mapa[$clave])) {
            echo json_encode(['ok' => false, 'msg' => 'Dominio no válido.']);
            exit;
        }

        $cfg = $mapa[$clave];
        $modo = (string) ($cfg['modo'] ?? 'delete');
        $tablas = (array) ($cfg['tablas'] ?? []);

        if ($modo === 'truncate') {
            $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
            try {
                foreach ($tablas as $tabla) {
                    if (mantenimiento_tabla_existe($pdo, (string) $tabla)) {
                        $pdo->exec('TRUNCATE TABLE `' . $tabla . '`');
                    }
                }
            } finally {
                $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
            }
        } else {
            foreach ($tablas as $tabla) {
                if (mantenimiento_tabla_existe($pdo, (string) $tabla)) {
                    $sqlDel = 'DELETE FROM `' . $tabla . '`';
                    if (!empty($cfg['where'])) {
                        $sqlDel .= ' WHERE ' . $cfg['where'];
                    }
                    $pdo->exec($sqlDel);
                }
            }
        }

        echo json_encode([
            'ok' => true,
            'msg' => 'Datos de "' . (string) ($cfg['label'] ?? $clave) . '" eliminados correctamente.',
        ]);
        exit;
    }

    require_once __DIR__ . '/../../../../includes/ceo_helper.php';

    if ($method === 'GET' && $action === 'ceo_get') {
        echo json_encode(array_merge(['ok' => true], ceo_estado_completo($pdo)), JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($method === 'POST' && $action === 'ceo_save') {
        $payload = [
            'nombre' => $_POST['nombre'] ?? '',
            'lead' => $_POST['lead'] ?? '',
            'lead_destacado' => $_POST['lead_destacado'] ?? '',
            'intro' => $_POST['intro'] ?? '',
            'intro_destacado' => $_POST['intro_destacado'] ?? '',
            'chip1' => $_POST['chip1'] ?? '',
            'chip2' => $_POST['chip2'] ?? '',
            'chip3' => $_POST['chip3'] ?? '',
        ];
        $res = ceo_contenido_guardar($pdo, $payload);
        echo json_encode(array_merge($res, [
            'contenido' => ceo_contenido_cargar($pdo),
        ]), JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($method === 'POST' && $action === 'ceo_perfil_subir') {
        if (empty($_FILES['perfil']) || !is_array($_FILES['perfil'])) {
            echo json_encode(['ok' => false, 'msg' => 'No se recibió la foto de perfil.']);
            exit;
        }
        $res = ceo_perfil_subir($_FILES['perfil']);
        echo json_encode($res, JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($method === 'POST' && $action === 'ceo_galeria_subir') {
        $files = $_FILES['galeria'] ?? null;
        if ($files === null || !is_array($files)) {
            echo json_encode(['ok' => false, 'msg' => 'No se recibieron fotos.']);
            exit;
        }
        // Normalizar single / multiple
        $lista = [];
        if (isset($files['tmp_name']) && is_array($files['tmp_name'])) {
            $n = count($files['tmp_name']);
            for ($i = 0; $i < $n; $i++) {
                $lista[] = [
                    'name' => $files['name'][$i] ?? '',
                    'type' => $files['type'][$i] ?? '',
                    'tmp_name' => $files['tmp_name'][$i] ?? '',
                    'error' => $files['error'][$i] ?? UPLOAD_ERR_NO_FILE,
                    'size' => $files['size'][$i] ?? 0,
                ];
            }
        } else {
            $lista[] = $files;
        }
        $okCount = 0;
        $lastMsg = '';
        foreach ($lista as $file) {
            if (!is_array($file)) {
                continue;
            }
            $r = ceo_galeria_subir_uno($file);
            if ($r['ok']) {
                $okCount++;
            }
            $lastMsg = (string) ($r['msg'] ?? $lastMsg);
        }
        if ($okCount === 0) {
            echo json_encode(['ok' => false, 'msg' => $lastMsg !== '' ? $lastMsg : 'No se pudieron subir las fotos.']);
            exit;
        }
        echo json_encode([
            'ok' => true,
            'msg' => $okCount === 1 ? 'Foto agregada a la galería.' : ($okCount . ' fotos agregadas.'),
            'galeria' => ceo_galeria_listar(),
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($method === 'POST' && $action === 'ceo_galeria_eliminar') {
        $archivo = (string) ($_POST['archivo'] ?? '');
        $res = ceo_galeria_eliminar($archivo);
        echo json_encode($res, JSON_UNESCAPED_UNICODE);
        exit;
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => $e->getMessage()]);
}
