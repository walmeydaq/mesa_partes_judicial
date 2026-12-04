<?php
declare(strict_types=1);

require_once __DIR__ . '/cuenta_menus_helper.php';

/**
 * Encabezado de módulo del panel de cuenta (icono + título alineado a la izquierda).
 *
 * @param string $iconClase Clase Font Awesome sin prefijo fas/far (ej. fa-user).
 * @param string $titulo Texto del título (se escapa HTML salvo $tituloEsHtml).
 * @param string $attrsAtributos Atributos extra del h2 (ej. id="mi-id").
 * @param bool $tituloEsHtml Si true, $titulo ya viene escapado o con HTML seguro.
 */
function cuenta_panel_heading(
    string $iconClase,
    string $titulo,
    string $attrsAtributos = '',
    bool $tituloEsHtml = false
): void {
    $iconClase = trim($iconClase);
    if (!preg_match('/^fa-[a-z0-9-]+$/', $iconClase)) {
        $iconClase = 'fa-circle';
    }

    $attrs = trim($attrsAtributos);
    $attrStr = $attrs !== '' ? ' ' . $attrs : '';
    $tituloOut = $tituloEsHtml
        ? $titulo
        : htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8');

    echo '<h2 class="panel-section__title"' . $attrStr . '>';
    echo '<span class="panel-section__title-icon" aria-hidden="true"><i class="fas '
        . htmlspecialchars($iconClase, ENT_QUOTES, 'UTF-8') . '"></i></span>';
    echo '<span class="panel-section__title-text">' . $tituloOut . '</span>';
    echo '</h2>';
}

/**
 * Encabezado con icono tomado del menú de cuenta (BD o menús fijos de perfil).
 *
 * @param list<array<string, mixed>> $menus
 */
function cuenta_panel_heading_menu(
    string $slug,
    string $titulo,
    array $menus,
    string $attrsAtributos = '',
    bool $tituloEsHtml = false
): void {
    cuenta_panel_heading(
        cuenta_menu_icono_por_slug($slug, $menus),
        $titulo,
        $attrsAtributos,
        $tituloEsHtml
    );
}
