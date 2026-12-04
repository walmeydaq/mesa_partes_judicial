<?php
declare(strict_types=1);

/**
 * Procesa foto de perfil igual que el panel de cuenta (JPEG, PNG, WEBP o GIF → WebP).
 * Redimensiona primordialmente por ancho (máx. 400px); el alto se ajusta proporcional.
 *
 * @param array<string, mixed> $file Elemento $_FILES['foto']
 * @return array{ok: bool, msg: string, db_url?: string}
 */
function usuario_procesar_foto_perfil_upload(PDO $pdo, int $idUsuario, array $file): array
{
    if ($idUsuario <= 0) {
        return ['ok' => false, 'msg' => 'Usuario no válido.'];
    }

    if (!isset($file['error']) || (int) $file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'msg' => 'No se seleccionó ninguna imagen o hubo un error.'];
    }

    $tmp = $file['tmp_name'] ?? '';
    if ($tmp === '' || !is_uploaded_file($tmp)) {
        return ['ok' => false, 'msg' => 'Archivo de subida no válido.'];
    }

    $infoImagen = @getimagesize($tmp);
    if (!$infoImagen) {
        return ['ok' => false, 'msg' => 'El archivo no es una imagen válida.'];
    }

    $anchoOrig = (int) $infoImagen[0];
    $altoOrig = (int) $infoImagen[1];
    $tipoImagen = (int) $infoImagen[2];
    $lienzoOrigen = null;
    if ($tipoImagen === IMAGETYPE_JPEG) {
        $lienzoOrigen = @imagecreatefromjpeg($tmp);
    }
    if ($tipoImagen === IMAGETYPE_PNG) {
        $lienzoOrigen = @imagecreatefrompng($tmp);
    }
    if ($tipoImagen === IMAGETYPE_WEBP) {
        $lienzoOrigen = @imagecreatefromwebp($tmp);
    }
    if ($tipoImagen === IMAGETYPE_GIF) {
        $lienzoOrigen = @imagecreatefromgif($tmp);
    }
    if (!$lienzoOrigen) {
        return ['ok' => false, 'msg' => 'Formato de imagen no soportado.'];
    }

    $maxAncho = 400;
    $nuevoAncho = $anchoOrig;
    $nuevoAlto = $altoOrig;
    if ($maxAncho > 0 && $anchoOrig > $maxAncho) {
        $ratio = $anchoOrig / $maxAncho;
        $nuevoAncho = $maxAncho;
        $nuevoAlto = (int) round($altoOrig / $ratio);
    }

    $lienzoDestino = imagecreatetruecolor((int) $nuevoAncho, (int) $nuevoAlto);
    imagealphablending($lienzoDestino, false);
    imagesavealpha($lienzoDestino, true);
    $transparente = imagecolorallocatealpha($lienzoDestino, 255, 255, 255, 127);
    imagefilledrectangle($lienzoDestino, 0, 0, (int) $nuevoAncho, (int) $nuevoAlto, $transparente);
    imagecopyresampled($lienzoDestino, $lienzoOrigen, 0, 0, 0, 0, (int) $nuevoAncho, (int) $nuevoAlto, $anchoOrig, $altoOrig);

    $root = dirname(__DIR__);
    $uploadDir = $root . DIRECTORY_SEPARATOR . 'img' . DIRECTORY_SEPARATOR . 'usuarios' . DIRECTORY_SEPARATOR;
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $fileName = 'user_' . $idUsuario . '_' . time() . '.webp';
    $targetPath = $uploadDir . $fileName;
    if (!imagewebp($lienzoDestino, $targetPath, 80)) {
        imagedestroy($lienzoOrigen);
        imagedestroy($lienzoDestino);
        return ['ok' => false, 'msg' => 'Error al guardar la imagen.'];
    }
    imagedestroy($lienzoOrigen);
    imagedestroy($lienzoDestino);

    $stmtSelect = $pdo->prepare('SELECT url_imagen FROM usuario WHERE id_usuario = :id');
    $stmtSelect->execute([':id' => $idUsuario]);
    $oldUrl = (string) $stmtSelect->fetchColumn();
    if ($oldUrl !== '' && strpos($oldUrl, 'default') === false && strpos($oldUrl, 'no-image') === false) {
        $oldFilePath = $root . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $oldUrl);
        if (file_exists($oldFilePath)) {
            @unlink($oldFilePath);
        }
    }

    $dbUrl = 'img/usuarios/' . $fileName;
    $stmt = $pdo->prepare('UPDATE usuario SET url_imagen = :url WHERE id_usuario = :id');
    $stmt->execute([':url' => $dbUrl, ':id' => $idUsuario]);

    return ['ok' => true, 'msg' => '', 'db_url' => $dbUrl];
}

/**
 * Quita la foto de perfil del usuario (vuelve a inicial).
 *
 * @return array{ok: bool, msg: string}
 */
function usuario_eliminar_foto_perfil(PDO $pdo, int $idUsuario): array
{
    if ($idUsuario <= 0) {
        return ['ok' => false, 'msg' => 'Usuario no válido.'];
    }

    $stmtSelect = $pdo->prepare('SELECT url_imagen FROM usuario WHERE id_usuario = :id');
    $stmtSelect->execute([':id' => $idUsuario]);
    $oldUrl = (string) ($stmtSelect->fetchColumn() ?: '');

    $pdo->prepare('UPDATE usuario SET url_imagen = NULL WHERE id_usuario = :id')
        ->execute([':id' => $idUsuario]);

    if ($oldUrl !== '' && strpos($oldUrl, 'default') === false && strpos($oldUrl, 'no-image') === false) {
        $root = dirname(__DIR__);
        $oldFilePath = $root . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, ltrim($oldUrl, '/'));
        if (is_file($oldFilePath) && preg_match('#[/\\\\]img[/\\\\]usuarios[/\\\\]#', $oldFilePath)) {
            @unlink($oldFilePath);
        }
    }

    return ['ok' => true, 'msg' => 'Foto eliminada.'];
}
