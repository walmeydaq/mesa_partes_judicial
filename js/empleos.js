(function () {
  'use strict';

  var btn = document.getElementById('emp-filters-toggle');
  var panel = document.getElementById('emp-filters-extra');
  if (btn && panel) {
    if (!panel.hasAttribute('hidden')) {
      btn.setAttribute('aria-expanded', 'true');
    }
    btn.addEventListener('click', function () {
      var open = panel.hasAttribute('hidden');
      if (open) panel.removeAttribute('hidden');
      else panel.setAttribute('hidden', '');
      btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  }

  function openCardDetail(card, e) {
    var url = card.getAttribute('data-href') || '';
    if (!url) return;
    if (e && (e.ctrlKey || e.metaKey || e.shiftKey || e.altKey || e.button === 1)) {
      window.open(url, '_blank', 'noopener');
      return;
    }
    window.location.href = url;
  }

  document.querySelectorAll('.dir-card--empleo[data-href]').forEach(function (card) {
    card.addEventListener('click', function (e) {
      if (e.defaultPrevented) return;
      if (e.target.closest('a, button, input, textarea, select, label, form')) return;
      openCardDetail(card, e);
    });
    card.addEventListener('keydown', function (e) {
      if (e.key !== 'Enter' && e.key !== ' ') return;
      if (e.target !== card) return;
      e.preventDefault();
      openCardDetail(card, e);
    });
  });

  var container = document.getElementById('pagination-container');
  var cfg = window.EMPLEOS_PAGINATION || {};
  if (!container || typeof window.AdminPagination === 'undefined') return;

  var totalItems = Number(cfg.total_items || container.getAttribute('data-total-items') || 0);
  if (totalItems <= 0) {
    container.innerHTML = '';
    return;
  }

  var queryBase = cfg.query && typeof cfg.query === 'object' ? Object.assign({}, cfg.query) : {};

  function buildUrl(page, perPage) {
    var params = new URLSearchParams();
    Object.keys(queryBase).forEach(function (k) {
      if (k === 'page' || k === 'per_page') return;
      var v = queryBase[k];
      if (v === undefined || v === null || v === '') return;
      params.set(k, String(v));
    });
    if (page > 1) params.set('page', String(page));
    if (perPage && perPage !== 15) params.set('per_page', String(perPage));
    var qs = params.toString();
    return window.location.pathname + (qs ? '?' + qs : '');
  }

  var page = Number(cfg.page || container.getAttribute('data-page') || 1);
  var perPage = Number(cfg.per_page || container.getAttribute('data-per-page') || 15);
  var totalPages = Number(cfg.total_pages || container.getAttribute('data-total-pages') || 1);

  window.AdminPagination.render(container, {
    currentPage: page,
    totalPages: totalPages,
    totalItems: totalItems,
    perPage: perPage,
    allowedPerPage: (window.AdminPagination.DEFAULT_ALLOWED || [15, 25, 50, 100]).slice(),
    onPageChange: function (p) {
      window.location.href = buildUrl(p, perPage);
    },
    onPerPageChange: function (n) {
      window.location.href = buildUrl(1, n);
    },
  });
})();
