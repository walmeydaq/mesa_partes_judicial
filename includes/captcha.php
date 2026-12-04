<?php

require_once __DIR__ . '/security_helper.php';
// includes/captcha.php
security_session_start();
header('Content-type: image/png');

// Generar código de 5 caracteres
$codigo = substr(str_shuffle("0123456789ABCDEFGHJKLMNPQRSTUVWXYZ"), 0, 5);
$_SESSION['captcha_code'] = $codigo;

// Crear imagen
$ancho = 120;
$alto = 40;
$imagen = imagecreate($ancho, $alto);

// Colores (adaptados a tu tema oliva)
$fondo = imagecolorallocate($imagen, 252, 252, 249); 
$texto_color = imagecolorallocate($imagen, 80, 133, 63); 
$lineas_color = imagecolorallocate($imagen, 200, 200, 200);

// Ruido visual
for($i=0; $i<6; $i++) {
    imageline($imagen, 0, rand()%$alto, $ancho, rand()%$alto, $lineas_color);
}

// Dibujar texto
imagestring($imagen, 5, 35, 12, $codigo, $texto_color);

imagepng($imagen);
imagedestroy($imagen);
?>