(function () {
  'use strict';

  function bindCardImageLoaders() {
    document.querySelectorAll('.mp-card__media img').forEach(function (img) {
      var wrap = img.closest('.mp-card__media');
      if (!wrap) return;
      function done() { wrap.classList.remove('is-loading'); }
      if (img.complete && img.naturalWidth) done();
      else {
        wrap.classList.add('is-loading');
        img.addEventListener('load', done);
        img.addEventListener('error', done);
      }
    });
  }

  function initOwnerMenus() {
    var cards = document.querySelectorAll('.mp-card__more');
    if (!cards.length) return;

    function closeAll(except) {
      document.querySelectorAll('.mp-card__more.is-open').forEach(function (wrap) {
        if (except && wrap === except) return;
        wrap.classList.remove('is-open');
        var btn = wrap.querySelector('.mp-card__more-btn');
        var menu = wrap.querySelector('.mp-card__more-menu');
        if (btn) btn.setAttribute('aria-expanded', 'false');
        if (menu) menu.hidden = true;
      });
    }

    document.addEventListener('click', function (e) {
      var btn = e.target.closest('.mp-card__more-btn');
      if (btn) {
        e.preventDefault();
        e.stopPropagation();
        var wrap = btn.closest('.mp-card__more');
        var menu = wrap && wrap.querySelector('.mp-card__more-menu');
        var willOpen = wrap && !wrap.classList.contains('is-open');
        closeAll(willOpen ? wrap : null);
        if (!wrap || !menu) return;
        wrap.classList.toggle('is-open', willOpen);
        btn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
        menu.hidden = !willOpen;
        return;
      }
      if (!e.target.closest('.mp-card__more')) {
        closeAll();
      }
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') closeAll();
    });
  }

  function initFiltersToggle() {
    var form = document.getElementById('mp-filters');
    var btn = document.getElementById('mp-filters-toggle');
    var panel = document.getElementById('mp-filters-panel');
    if (!form || !btn || !panel) return;

    var mq = window.matchMedia('(max-width: 900px)');
    var userToggled = false;
    var hasActive = form.classList.contains('has-active');

    function setOpen(open) {
      form.classList.toggle('is-open', open);
      form.classList.toggle('is-collapsed', !open);
      btn.setAttribute('aria-expanded', open ? 'true' : 'false');
      btn.setAttribute('aria-label', open ? 'Ocultar filtros' : 'Mostrar filtros');
      var icon = btn.querySelector('[data-mp-filter-icon]');
      if (icon) {
        icon.className = open ? 'fas fa-chevron-up' : 'fas fa-chevron-down';
      }
    }

    function applyDefault() {
      if (userToggled) return;
      setOpen(!mq.matches || hasActive);
    }

    btn.addEventListener('click', function () {
      userToggled = true;
      setOpen(!form.classList.contains('is-open'));
    });

    if (typeof mq.addEventListener === 'function') {
      mq.addEventListener('change', applyDefault);
    } else if (typeof mq.addListener === 'function') {
      mq.addListener(applyDefault);
    }
    applyDefault();
  }

  bindCardImageLoaders();
  initOwnerMenus();
  initFiltersToggle();

  var container = document.getElementById('pagination-container');
  var cfg = window.MARKETPLACE_PAGINATION || {};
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
