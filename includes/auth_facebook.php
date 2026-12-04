<?php
declare(strict_types=1);

// includes/auth_facebook.php


/**
 * Login con Facebook (OAuth 2.0). Usa Guzzle del vendor existente.
 *
 * Meta for Developers (developers.facebook.com):
 * - App → Añadir producto "Facebook Login".
 * - Facebook Login → Configuración → URI de redireccionamiento de OAuth válidos:
 *   debe figurar exactamente la URL de callback (la misma que usa este script en tu dominio,
 *   por ejemplo https://elonperu.com/includes/auth_facebook.php). Si pruebas en local,
 *   añade también http://localhost/includes/auth_facebook.php (o tu host virtual).
 * - Configuración → Básico: copiar "Id. de la aplicación" y "Clave secreta" abajo.
 * - App en modo desarrollo: añadir personas de prueba en Roles si hace falta.
 */

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/../core/db.php';
require_once __DIR__ . '/security_helper.php';
require_once __DIR__ . '/oauth_secrets_helper.php';

use GuzzleHttp\Client;

security_session_start();

const FB_GRAPH_VERSION = 'v21.0';

$fbCreds = oauth_facebook_credentials();
$appId = $fbCreds['app_id'];
$appSecret = $fbCreds['app_secret'];
$redirectUri = oauth_canonical_redirect_uri('includes/auth_facebook.php', $pdo);

$http = new Client(['timeout' => 20, 'http_errors' => false]);

if (isset($_GET['error'])) {
    header('Location: ../login.php?error=auth');
    exit;
}

if (!isset($_GET['code'])) {
    if ($appId === '' || $appSecret === '' || $redirectUri === '') {
        error_log('Facebook Auth: faltan FACEBOOK_APP_* en sisprocu.env o url_web en configuración');
        header('Location: ../login.php?error=auth');
        exit;
    }
    $state = bin2hex(random_bytes(16));
    $_SESSION['fb_oauth_state'] = $state;
    $dialogUrl = 'https://www.facebook.com/' . FB_GRAPH_VERSION . '/dialog/oauth?' . http_build_query([
        'client_id' => $appId,
        'redirect_uri' => $redirectUri,
        'state' => $state,
        'scope' => 'email,public_profile',
        'response_type' => 'code',
    ]);
    header('Location: ' . $dialogUrl);
    exit;
}

try {
    if ($appId === '' || $appSecret === '' || $redirectUri === '') {
        throw new RuntimeException('Credenciales Facebook no configuradas');
    }

    $returnedState = $_GET['state'] ?? '';
    $savedState = $_SESSION['fb_oauth_state'] ?? '';
    unset($_SESSION['fb_oauth_state']);
    if ($savedState === '' || !hash_equals($savedState, (string) $returnedState)) {
        header('Location: ../login.php?error=auth');
        exit;
    }

    $tokenUrl = 'https://graph.facebook.com/' . FB_GRAPH_VERSION . '/oauth/access_token';
    $tokenRes = $http->get($tokenUrl, [
        'query' => [
            'client_id' => $appId,
            'redirect_uri' => $redirectUri,
            'client_secret' => $appSecret,
            'code' => $_GET['code'],
        ],
    ]);

    $tokenJson = json_decode((string) $tokenRes->getBody(), true);
    if (!is_array($tokenJson) || empty($tokenJson['access_token'])) {
        error_log('Facebook token response: ' . (string) $tokenRes->getBody());
        header('Location: ../login.php?error=auth');
        exit;
    }
    $accessToken = $tokenJson['access_token'];

    $meUrl = 'https://graph.facebook.com/' . FB_GRAPH_VERSION . '/me';
    $meRes = $http->get($meUrl, [
        'query' => [
            'fields' => 'id,email,first_name,last_name,name,picture.type(large)',
            'access_token' => $accessToken,
        ],
    ]);

    $me = json_decode((string) $meRes->getBody(), true);
    if (!is_array($me) || isset($me['error'])) {
        error_log('Facebook /me: ' . (string) $meRes->getBody());
        header('Location: ../login.php?error=auth');
        exit;
    }

    $email = isset($me['email']) ? trim((string) $me['email']) : '';
    if ($email === '') {
        header('Location: ../login.php?error=auth');
        exit;
    }

    $nombres = trim((string) ($me['first_name'] ?? ''));
    $apellidos = trim((string) ($me['last_name'] ?? ''));
    if ($nombres === '' && $apellidos === '' && !empty($me['name'])) {
        $nameParts = preg_split('/\s+/u', trim((string) $me['name']), 2);
        $nombres = $nameParts[0] ?? '';
        $apellidos = $nameParts[1] ?? '';
    }

    $profilePictureUrl = null;
    if (!empty($me['picture']['data']['url'])) {
        $profilePictureUrl = (string) $me['picture']['data']['url'];
    }

    $stmt = $pdo->prepare("SELECT id_usuario, nombres, apellidos, dni, email, rol, url_imagen, estado FROM usuario WHERE email = :email LIMIT 1");
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch();

    if ($user) {
        if (($user['estado'] ?? '') !== 'activo') {
            header('Location: ../login.php?error=cuenta_inactiva');
            exit;
        }
        security_regenerate_session_on_login();
        $_SESSION['usuario'] = [
            'id'         => (int) $user['id_usuario'],
            'nombres'    => $user['nombres'],
            'apellidos'  => $user['apellidos'],
            'email'      => $user['email'],
            'rol'        => $user['rol'],
            'url_imagen' => $user['url_imagen'],
        ];
        if (empty($user['dni'])) {
            header('Location: ../completar_datos.php');
        } else {
            require_once __DIR__ . '/url_helper.php';
            header('Location: ' . site_url_cuenta());
        }
    } else {
        $stmtIns = $pdo->prepare("INSERT INTO usuario (nombres, apellidos, email, email_verificado, rol, fecha_registro) VALUES (?, ?, ?, 1, 'cliente', NOW())");
        $stmtIns->execute([$nombres, $apellidos, $email]);
        $nuevoId = (int) $pdo->lastInsertId();

        $dbUrl = 'img/usuarios/default.jpg';

        if (!empty($profilePictureUrl)) {
            $temp_file = __DIR__ . '/../img/usuarios/temp_' . $nuevoId . '.tmp';
            $contenido = @file_get_contents($profilePictureUrl);

            if ($contenido && file_put_contents($temp_file, $contenido)) {
                $infoImagen = @getimagesize($temp_file);

                if ($infoImagen) {
                    $anchoOrig  = $infoImagen[0];
                    $altoOrig   = $infoImagen[1];
                    $tipoImagen = $infoImagen[2];

                    $lienzoOrigen = null;
                    switch ($tipoImagen) {
                        case IMAGETYPE_JPEG:
                            $lienzoOrigen = imagecreatefromjpeg($temp_file);
                            break;
                        case IMAGETYPE_PNG:
                            $lienzoOrigen = imagecreatefrompng($temp_file);
                            break;
                        case IMAGETYPE_WEBP:
                            $lienzoOrigen = imagecreatefromwebp($temp_file);
                            break;
                    }

                    if ($lienzoOrigen) {
                        $maxAncho = 400;
                        $maxAlto = 400;
                        $nuevoAncho = $anchoOrig;
                        $nuevoAlto = $altoOrig;

                        if ($anchoOrig > $maxAncho || $altoOrig > $maxAlto) {
                            $ratio = $anchoOrig / $altoOrig;
                            if ($anchoOrig > $altoOrig) {
                                $nuevoAncho = $maxAncho;
                                $nuevoAlto = $maxAncho / $ratio;
                            } else {
                                $nuevoAlto = $maxAlto;
                                $nuevoAncho = $maxAlto * $ratio;
                            }
                        }

                        $lienzoDestino = imagecreatetruecolor((int) $nuevoAncho, (int) $nuevoAlto);
                        imagealphablending($lienzoDestino, false);
                        imagesavealpha($lienzoDestino, true);
                        $transparente = imagecolorallocatealpha($lienzoDestino, 255, 255, 255, 127);
                        imagefilledrectangle($lienzoDestino, 0, 0, (int) $nuevoAncho, (int) $nuevoAlto, $transparente);

                        imagecopyresampled($lienzoDestino, $lienzoOrigen, 0, 0, 0, 0, (int) $nuevoAncho, (int) $nuevoAlto, $anchoOrig, $altoOrig);

                        $uploadDir = __DIR__ . '/../img/usuarios/';
                        if (!is_dir($uploadDir)) {
                            mkdir($uploadDir, 0755, true);
                        }

                        $fileName = 'user_' . $nuevoId . '_' . time() . '.webp';
                        $targetPath = $uploadDir . $fileName;

                        if (imagewebp($lienzoDestino, $targetPath, 80)) {
                            $dbUrl = 'img/usuarios/' . $fileName;
                            $pdo->prepare("UPDATE usuario SET url_imagen = ? WHERE id_usuario = ?")->execute([$dbUrl, $nuevoId]);
                        }

                        imagedestroy($lienzoOrigen);
                        imagedestroy($lienzoDestino);
                    }
                }
                @unlink($temp_file);
            }
        }

        security_regenerate_session_on_login();
        $_SESSION['usuario'] = [
            'id'         => $nuevoId,
            'nombres'    => $nombres,
            'apellidos'  => $apellidos,
            'email'      => $email,
            'rol'        => 'cliente',
            'url_imagen' => $dbUrl,
        ];

        try {
            require_once __DIR__ . '/usuario_email_verificacion_helper.php';
            $bienvenida = usuario_email_enviar_bienvenida($pdo, $nuevoId, null);
            if (!$bienvenida['ok']) {
                error_log('Facebook Auth bienvenida id=' . $nuevoId . ': ' . ($bienvenida['msg'] ?? ''));
            }
        } catch (Throwable $mailEx) {
            error_log('Facebook Auth bienvenida: ' . $mailEx->getMessage());
        }

        header('Location: ../completar_datos.php');
    }
    exit;
} catch (Throwable $e) {
    error_log('Error en Facebook Auth: ' . $e->getMessage());
    header('Location: ../login.php?error=1');
    exit;
}
