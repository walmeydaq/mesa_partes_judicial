<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/security_helper.php';
require_once __DIR__ . '/../includes/image_upload_helper.php';
header('Content-Type: application/json; charset=utf-8');
security_session_start();

require __DIR__ . '/../core/db.php';

$tiposPermitidos = ['sugerencia', 'recomendacion', 'mejora'];

/**
 * @return bool
 */
function sugerencias_imagen_path_valida(string $path): bool
{
    return (bool) preg_match('#^img/sugerencias/[A-Za-z0-9._-]+\.webp$#', $path);
}

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Método no permitido');
    }

    $tokenPost = (string) ($_POST['csrf_token'] ?? '');
    $tokenSession = (string) ($_SESSION['csrf_token'] ?? '');
    if ($tokenPost === '' || $tokenSession === '' || !hash_equals($tokenSession, $tokenPost)) {
        throw new Exception('Error de seguridad: la sesión ha expirado o la solicitud es inválida.');
    }

    $tipo = strtolower(trim((string) ($_POST['tipo'] ?? 'sugerencia')));
    $nombre = trim((string) ($_POST['nombre'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $celular = trim((string) ($_POST['celular'] ?? ''));
    $titulo = trim((string) ($_POST['titulo'] ?? ''));
    $mensaje = trim((string) ($_POST['mensaje'] ?? ''));
    $captcha = strtoupper(trim((string) ($_POST['captcha'] ?? '')));

    if (!in_array($tipo, $tiposPermitidos, true)) {
        throw new Exception('Tipo de mensaje no válido.');
    }
    if ($nombre === '' || $email === '' || $mensaje === '') {
        throw new Exception('Por favor completa los campos obligatorios.');
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new Exception('El correo electrónico no es válido.');
    }
    if (mb_strlen($nombre, 'UTF-8') > 150) {
        throw new Exception('El nombre no puede superar 150 caracteres.');
    }
    if (mb_strlen($email, 'UTF-8') > 150) {
        throw new Exception('El correo no puede superar 150 caracteres.');
    }
    if (mb_strlen($titulo, 'UTF-8') > 200) {
        throw new Exception('El título no puede superar 200 caracteres.');
    }
    if (mb_strlen($mensaje, 'UTF-8') > 4000) {
        throw new Exception('El mensaje no puede superar 4000 caracteres.');
    }
    if ($celular !== '' && !preg_match('/^[0-9+]{6,15}$/', $celular)) {
        throw new Exception('El teléfono no es válido.');
    }

    if (!isset($_SESSION['captcha_code']) || $captcha !== (string) $_SESSION['captcha_code']) {
        throw new Exception('El código de seguridad (Captcha) es incorrecto.');
    }

    $urlImagen = '';
    $file = $_FILES['imagen'] ?? null;
    $hasFile = is_array($file)
        && isset($file['error'])
        && (int) $file['error'] !== UPLOAD_ERR_NO_FILE;

    if ($hasFile) {
        $resImg = image_upload_procesar($file, 'img/sugerencias', 'sug_', 1366, 5 * 1024 * 1024);
        if (!$resImg['ok'] || empty($resImg['db_url'])) {
            throw new Exception($resImg['msg'] ?: 'No se pudo procesar la imagen.');
        }
        $urlImagen = (string) $resImg['db_url'];
        if (!sugerencias_imagen_path_valida($urlImagen)) {
            $full = __DIR__ . '/../' . str_replace('/', DIRECTORY_SEPARATOR, $urlImagen);
            if (is_file($full)) {
                @unlink($full);
            }
            throw new Exception('Ruta de imagen no válida.');
        }
    }

    $idUsuario = null;
    if (!empty($_SESSION['usuario']['id_usuario'])) {
        $idUsuario = (int) $_SESSION['usuario']['id_usuario'];
        if ($idUsuario <= 0) {
            $idUsuario = null;
        }
    }

    $ip = '';
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $parts = explode(',', (string) $_SERVER['HTTP_X_FORWARDED_FOR']);
        $ip = trim($parts[0]);
    } elseif (!empty($_SERVER['REMOTE_ADDR'])) {
        $ip = (string) $_SERVER['REMOTE_ADDR'];
    }
    $ip = mb_substr($ip, 0, 45, 'UTF-8');

    try {
        $sql = 'INSERT INTO sugerencia (tipo, nombre, email, celular, titulo, mensaje, url_imagen, id_usuario, ip)
                VALUES (:tipo, :nombre, :email, :celular, :titulo, :mensaje, :url_imagen, :id_usuario, :ip)';
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':tipo' => $tipo,
            ':nombre' => $nombre,
            ':email' => $email,
            ':celular' => $celular,
            ':titulo' => $titulo,
            ':mensaje' => $mensaje,
            ':url_imagen' => $urlImagen,
            ':id_usuario' => $idUsuario,
            ':ip' => $ip,
        ]);
    } catch (Throwable $e) {
        if ($urlImagen !== '' && sugerencias_imagen_path_valida($urlImagen)) {
            $full = __DIR__ . '/../' . str_replace('/', DIRECTORY_SEPARATOR, $urlImagen);
            if (is_file($full)) {
                @unlink($full);
            }
        }
        throw $e;
    }

    unset($_SESSION['captcha_code']);

    echo json_encode([
        'ok' => true,
        'msg' => '¡Gracias! Tu sugerencia fue enviada correctamente.',
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    echo json_encode(['ok' => false, 'msg' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
