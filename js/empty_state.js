/**
 * empty_state.js — Bloque estándar sin resultados (fondo blanco + icono + mensaje)
 */
(function (global) {
  'use strict';

  function esc(s) {
    return typeof global.escapeHtml === 'function'
      ? global.escapeHtml(s)
      : String(s == null ? '' : s);
  }

  /**
   * @param {string} message
   * @param {string} [iconClass='fa-solid fa-inbox']
   * @param {string} [extraClass='']
   */
  function buildSectionEmptyBlock(message, iconClass, extraClass) {
    const icon = iconClass || 'fa-solid fa-inbox';
    const extra = extraClass ? ' ' + extraClass : '';
    return (
      '<div class="section-empty-block' + extra + '" role="status">' +
        '<i class="' + esc(icon) + ' section-empty-block__icon" aria-hidden="true"></i>' +
        '<p class="section-empty-block__text">' + esc(message) + '</p>' +
      '</div>'
    );
  }

  global.buildSectionEmptyBlock = buildSectionEmptyBlock;

  /** Fin de listado / scroll infinito (mismo bloque blanco, icono de cierre). */
  function buildSectionEndBlock(message, iconClass) {
    return buildSectionEmptyBlock(
      message,
      iconClass || 'fa-solid fa-circle-check',
      'section-empty-block--end'
    );
  }

  global.buildSectionEndBlock = buildSectionEndBlock;
})(window);
