<?php
declare(strict_types=1);

// includes/auth_google.php


require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/../core/db.php';
require_once __DIR__ . '/client_ip.php';
require_once __DIR__ . '/security_helper.php';
require_once __DIR__ . '/oauth_secrets_helper.php';

security_session_start();

$gCreds = oauth_google_credentials();
$clientID = $gCreds['client_id'];
$clientSecret = $gCreds['client_secret'];
$redirectUri = oauth_canonical_redirect_uri('includes/auth_google.php', $pdo);
if ($clientID === '' || $clientSecret === '' || $redirectUri === '') {
    error_log('Google Auth: faltan GOOGLE_CLIENT_* en sisprocu.env o url_web en configuración');
    header('Location: ../login.php?error=auth');
    exit;
}

$client = new Google_Client();
$client->setClientId($clientID);
$client->setClientSecret($clientSecret);
$client->setRedirectUri($redirectUri);
$client->addScope('email');
$client->addScope('profile');

if (isset($_GET['error'])) {
    header('Location: ../login.php?error=auth');
    exit;
}

if (isset($_GET['code'])) {
    try {
        $returnedState = (string) ($_GET['state'] ?? '');
        $savedState = (string) ($_SESSION['google_oauth_state'] ?? '');
        unset($_SESSION['google_oauth_state']);
        if ($savedState === '' || !hash_equals($savedState, $returnedState)) {
            header('Location: ../login.php?error=auth');
            exit;
        }

        $token = $client->fetchAccessTokenWithAuthCode($_GET['code']);
        if (isset($token['error'])) {
            header('Location: ../login.php?error=auth');
            exit;
        }
        $client->setAccessToken($token);

        $google_oauth = new Google_Service_Oauth2($client);
        $google_account_info = $google_oauth->userinfo->get();
        
        $email = $google_account_info->email;
        $nombres = $google_account_info->givenName;
        $apellidos = $google_account_info->familyName;
        $google_picture = $google_account_info->picture;

        // Verificar si el usuario ya existe[cite: 25]
        $stmt = $pdo->prepare("SELECT id_usuario, nombres, apellidos, dni, email, rol, url_imagen, estado FROM usuario WHERE email = :email LIMIT 1");
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        if ($user) {
            if (($user['estado'] ?? '') !== 'activo') {
                header('Location: ../login.php?error=cuenta_inactiva');
                exit;
            }
            $ipAcceso = client_ip();
            $pdo->prepare('UPDATE usuario SET fecha_ult_acceso = NOW(), ultima_ip = :ip WHERE id_usuario = :id')
                ->execute([':ip' => $ipAcceso, ':id' => $user['id_usuario']]);

            security_regenerate_session_on_login();
            $_SESSION['usuario'] = [
                'id'         => (int)$user['id_usuario'],
                'nombres'    => $user['nombres'],
                'apellidos'  => $user['apellidos'],
                'email'      => $user['email'],
                'rol'        => $user['rol'],
                'url_imagen' => $user['url_imagen']
            ];
            if (empty($user['dni'])) {
                header('Location: ../completar_datos_registro.php');
            } else {
                require_once __DIR__ . '/url_helper.php';
                header('Location: ' . site_url_cuenta());
            }
        } else {
            // Caso 2: Usuario nuevo - Registrar en la BD[cite: 25]
            $ipNuevo = client_ip();
            $stmtIns = $pdo->prepare("INSERT INTO usuario (nombres, apellidos, email, email_verificado, rol, fecha_registro, fecha_ult_acceso, ultima_ip) VALUES (?, ?, ?, 1, 'usuario', NOW(), NOW(), ?)");
            $stmtIns->execute([$nombres, $apellidos, $email, $ipNuevo]);
            $nuevoId = (int)$pdo->lastInsertId();

            // LOGICA DE PROCESAMIENTO DE IMAGEN (Siguiendo usuario_panel_foto.php)
            $dbUrl = 'img/usuarios/default.jpg'; // Fallback
            
            if (!empty($google_picture)) {
                $temp_file = __DIR__ . '/../img/usuarios/temp_' . $nuevoId . '.tmp';
                $contenido = @file_get_contents($google_picture);

                if ($contenido && file_put_contents($temp_file, $contenido)) {
                    $infoImagen = @getimagesize($temp_file);
                    
                    if ($infoImagen) {
                        $anchoOrig  = $infoImagen[0];
                        $altoOrig   = $infoImagen[1];
                        $tipoImagen = $infoImagen[2];

                        $lienzoOrigen = null;
                        switch ($tipoImagen) {
                            case IMAGETYPE_JPEG: $lienzoOrigen = imagecreatefromjpeg($temp_file); break;
                            case IMAGETYPE_PNG:  $lienzoOrigen = imagecreatefrompng($temp_file); break;
                            case IMAGETYPE_WEBP: $lienzoOrigen = imagecreatefromwebp($temp_file); break;
                        }

                        if ($lienzoOrigen) {
                            // Redimensionar (Max 400px)
                            $maxAncho = 400; $maxAlto = 400;
                            $nuevoAncho = $anchoOrig; $nuevoAlto = $altoOrig;

                            if ($anchoOrig > $maxAncho || $altoOrig > $maxAlto) {
                                $ratio = $anchoOrig / $altoOrig;
                                if ($anchoOrig > $altoOrig) {
                                    $nuevoAncho = $maxAncho; $nuevoAlto = $maxAncho / $ratio;
                                } else {
                                    $nuevoAlto = $maxAlto; $nuevoAncho = $maxAlto * $ratio;
                                }
                            }

                            $lienzoDestino = imagecreatetruecolor((int)$nuevoAncho, (int)$nuevoAlto);
                            imagealphablending($lienzoDestino, false);
                            imagesavealpha($lienzoDestino, true);
                            $transparente = imagecolorallocatealpha($lienzoDestino, 255, 255, 255, 127);
                            imagefilledrectangle($lienzoDestino, 0, 0, (int)$nuevoAncho, (int)$nuevoAlto, $transparente);

                            imagecopyresampled($lienzoDestino, $lienzoOrigen, 0, 0, 0, 0, (int)$nuevoAncho, (int)$nuevoAlto, $anchoOrig, $altoOrig);

                            // Guardar como WebP
                            $uploadDir = __DIR__ . '/../img/usuarios/';
                            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

                            $fileName = 'user_' . $nuevoId . '_' . time() . '.webp';
                            $targetPath = $uploadDir . $fileName;

                            if (imagewebp($lienzoDestino, $targetPath, 80)) {
                                $dbUrl = 'img/usuarios/' . $fileName;
                                // Actualizar la URL de imagen en la BD para el nuevo usuario
                                $pdo->prepare("UPDATE usuario SET url_imagen = ? WHERE id_usuario = ?")->execute([$dbUrl, $nuevoId]);
                            }

                            imagedestroy($lienzoOrigen);
                            imagedestroy($lienzoDestino);
                        }
                    }
                    @unlink($temp_file); // Borrar temporal
                }
            }

            // ESTABLECER LA SESIÓN PARA EL NUEVO USUARIO[cite: 25]
            security_regenerate_session_on_login();
            $_SESSION['usuario'] = [
                'id'         => $nuevoId,
                'nombres'    => $nombres,
                'apellidos'  => $apellidos,
                'email'      => $email,
                'rol'        => 'usuario',
                'url_imagen' => $dbUrl
            ];

            try {
                require_once __DIR__ . '/usuario_email_verificacion_helper.php';
                $bienvenida = usuario_email_enviar_bienvenida($pdo, $nuevoId, null);
                if (!$bienvenida['ok']) {
                    error_log('Google Auth bienvenida id=' . $nuevoId . ': ' . ($bienvenida['msg'] ?? ''));
                }
            } catch (Throwable $mailEx) {
                error_log('Google Auth bienvenida: ' . $mailEx->getMessage());
            }

            header('Location: ../completar_datos_registro.php');
        }
        exit;
    } catch (Exception $e) {
        error_log("Error en Google Auth: " . $e->getMessage());
        header('Location: ../login.php?error=1');
        exit;
    }        
} else {
    $state = bin2hex(random_bytes(16));
    $_SESSION['google_oauth_state'] = $state;
    $client->setState($state);
    header('Location: ' . $client->createAuthUrl());
    exit;
}