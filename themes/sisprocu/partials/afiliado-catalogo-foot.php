<?php
declare(strict_types=1);
/** Cierre mínimo del catálogo afiliado (solo scripts de página). */
if (isset($pageScripts) && is_array($pageScripts)) {
    foreach ($pageScripts as $script) {
        $src = htmlspecialchars((string) $script, ENT_QUOTES, 'UTF-8');
        echo '<script src="' . $src . '" defer></script>' . "\n";
    }
}
?>
</body>
</html>
