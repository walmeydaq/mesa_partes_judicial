<?php
declare(strict_types=1);

/**
 * Entrada HTTP 404 (ErrorDocument y /404).
 * Mensaje de enlace inexistente + promoción de Comunidad.
 */

require_once __DIR__ . '/core/config_load.php';
require_once __DIR__ . '/core/db.php';
require_once __DIR__ . '/includes/pagina_404_helper.php';

pagina_404_mostrar();
