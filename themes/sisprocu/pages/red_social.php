<?php
/**
 * Red Social — feed de publicaciones y módulos laterales (ex portada 3 columnas).
 */
if (!defined('THEME_NAME')) {
    http_response_code(403);
    exit('Acceso denegado.');
}
?>
<main class="red-social-page" id="red-social-main">
  <?php include __DIR__ . '/../partials/home-portada-columnas.php'; ?>
</main>
