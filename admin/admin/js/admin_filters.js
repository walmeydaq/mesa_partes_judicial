/**
 * admin_filters.js — Panel de filtros colapsable reutilizable (CSP-safe)
 *
 * Uso en cualquier módulo admin:
 * 1. Envolver título + panel en .admin-filters con data-admin-filters
 * 2. Botón .admin-filters__toggle junto al h2 (ver .admin-filters--inline-title)
 * 3. Panel en .admin-filters__panel.filters-bar (cerrado por defecto con hidden)
 * 4. AdminFilters.initAll() se ejecuta al cargar; o AdminFilters.init(root, options)
 * 5. Botón Filtrar con data-filters-apply; acciones en .filter-group.filter-actions
 * 6. Tras aplicar/limpiar filtros: instance.refreshBadge()
 */
(function (global) {
  'use strict';

  function $(sel, root) {
    return (root || document).querySelector(sel);
  }

  function hasValue(el) {
    if (!el || el.disabled) return false;
    const tag = (el.tagName || '').toLowerCase();
    if (tag === 'select') {
      return String(el.value || '').trim() !== '';
    }
    if (el.type === 'checkbox' || el.type === 'radio') {
      return el.checked;
    }
    return String(el.value || '').trim() !== '';
  }

  function countActive(root) {
    if (!root) return 0;
    const panel = root.querySelector('.admin-filters__panel');
    if (!panel) return 0;
    const fields = panel.querySelectorAll('.filter-input, input.filter-input, select.filter-input, textarea.filter-input');
    let n = 0;
    fields.forEach((el) => {
      if (hasValue(el)) n += 1;
    });
    return n;
  }

  function createInstance(root, options) {
    if (!root || root.dataset.adminFiltersInit === '1') {
      return root && root._adminFiltersInstance ? root._adminFiltersInstance : null;
    }

    const opts = options || {};
    const toggle = root.querySelector('.admin-filters__toggle');
    const panel = root.querySelector('.admin-filters__panel');
    const badge = root.querySelector('.admin-filters__badge');

    if (!toggle || !panel) {
      return null;
    }

    const panelId = panel.id || ('admin-filters-panel-' + Math.random().toString(36).slice(2, 9));
    if (!panel.id) panel.id = panelId;
    toggle.setAttribute('aria-controls', panelId);

    const instance = {
      root,
      toggle,
      panel,
      badge,
      isOpen() {
        return panel.classList.contains('is-open');
      },
      open() {
        panel.hidden = false;
        panel.classList.add('is-open');
        toggle.setAttribute('aria-expanded', 'true');
        toggle.classList.add('is-active');
        if (typeof opts.onOpen === 'function') opts.onOpen(instance);
      },
      close() {
        panel.classList.remove('is-open');
        toggle.setAttribute('aria-expanded', 'false');
        toggle.classList.remove('is-active');
        panel.hidden = true;
        if (typeof opts.onClose === 'function') opts.onClose(instance);
      },
      togglePanel() {
        if (instance.isOpen()) instance.close();
        else instance.open();
      },
      refreshBadge() {
        if (!badge) return;
        const n = countActive(root);
        badge.textContent = String(n);
        badge.hidden = n <= 0;
      },
    };

    toggle.addEventListener('click', () => {
      instance.togglePanel();
    });

    if (opts.closeOnApply) {
      root.addEventListener('click', (e) => {
        const applyBtn = e.target.closest('[data-filters-apply]');
        if (applyBtn && root.contains(applyBtn)) {
          instance.refreshBadge();
          if (opts.closeOnApply === true) instance.close();
        }
      });
    }

    panel.addEventListener('change', () => instance.refreshBadge());
    panel.addEventListener('input', () => instance.refreshBadge());

    root.dataset.adminFiltersInit = '1';
    root._adminFiltersInstance = instance;
    instance.refreshBadge();

    if (opts.defaultOpen === true) {
      instance.open();
    }

    return instance;
  }

  const AdminFilters = {
    countActive,
    init(root, options) {
      if (!root) return null;
      if (typeof root === 'string') {
        root = document.querySelector(root);
      }
      return createInstance(root, options || {});
    },
    initAll(options) {
      const opts = options || {};
      const nodes = document.querySelectorAll('[data-admin-filters]:not([data-admin-filters-init])');
      const instances = [];
      nodes.forEach((el) => {
        const inst = createInstance(el, opts);
        if (inst) instances.push(inst);
      });
      return instances;
    },
  };

  document.addEventListener('DOMContentLoaded', () => {
    AdminFilters.initAll();
  });

  global.AdminFilters = AdminFilters;
})(window);
