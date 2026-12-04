/**
 * admin_empty.js — Estado vacío unificado para listados admin (CSP-safe)
 *
 * Uso:
 *   AdminEmptyState.render(container, { icon: 'fas fa-inbox', message: 'Sin pedidos.' });
 *   tbody.innerHTML = AdminEmptyState.tableRow(8, { icon: 'fas fa-folder-open', message: 'Sin registros.' });
 */
(function (global) {
  'use strict';

  const DEFAULT_ICON = 'fas fa-inbox';
  const DEFAULT_MESSAGE = 'Sin registros para mostrar.';

  function esc(s) {
    return String(s == null ? '' : s)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  /**
   * @param {{ icon?: string, message?: string }} [opts]
   * @returns {string}
   */
  function html(opts) {
    const o = opts || {};
    const icon = o.icon || DEFAULT_ICON;
    const message = o.message || DEFAULT_MESSAGE;
    return (
      '<div class="admin-empty-state" role="status">' +
      '<i class="' + esc(icon) + '" aria-hidden="true"></i>' +
      '<p>' + esc(message) + '</p>' +
      '</div>'
    );
  }

  /**
   * @param {number} colspan
   * @param {{ icon?: string, message?: string }} [opts]
   * @returns {string}
   */
  function tableRow(colspan, opts) {
    const cols = Math.max(1, parseInt(String(colspan), 10) || 1);
    return '<tr class="admin-empty-state-row"><td colspan="' + cols + '">' + html(opts) + '</td></tr>';
  }

  /**
   * @param {HTMLElement|null} container
   * @param {{ icon?: string, message?: string }} [opts]
   */
  function render(container, opts) {
    if (!container) return;
    container.innerHTML = html(opts);
  }

  global.AdminEmptyState = { html, tableRow, render };
})(window);
