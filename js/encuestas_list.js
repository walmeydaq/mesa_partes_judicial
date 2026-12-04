(function () {
  'use strict';
  const cfg = window.ENC_PUBLIC || {};
  const list = document.getElementById('enc-list');
  if (!list) return;
  const ambito = list.getAttribute('data-ambito') || '';

  const PER_PAGE_OPTIONS = (window.AdminPagination && window.AdminPagination.DEFAULT_ALLOWED)
    ? window.AdminPagination.DEFAULT_ALLOWED.slice()
    : [15, 25, 50, 100];

  let page = 1;
  let perPage = PER_PAGE_OPTIONS[0] || 15;

  function esc(s) {
    return String(s == null ? '' : s)
      .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  }

  function imgUrl(path) {
    const p = String(path || '').trim();
    if (!p) return '';
    if (/^https?:\/\//i.test(p) || p.charAt(0) === '/') return p;
    return '/' + p.replace(/^\/+/, '');
  }

  function initFromUrl() {
    const params = new URLSearchParams(window.location.search);
    const pageFromUrl = parseInt(params.get('page') || '1', 10);
    if (pageFromUrl > 1) page = pageFromUrl;
    const perFromUrl = parseInt(params.get('per_page') || '0', 10);
    if (perFromUrl && PER_PAGE_OPTIONS.indexOf(perFromUrl) !== -1) {
      perPage = perFromUrl;
    }
  }

  function syncUrl() {
    const params = new URLSearchParams();
    if (ambito) params.set('ambito', ambito);
    if (page > 1) params.set('page', String(page));
    if (perPage && perPage !== (PER_PAGE_OPTIONS[0] || 15)) {
      params.set('per_page', String(perPage));
    }
    const qs = params.toString();
    window.history.replaceState({}, '', window.location.pathname + (qs ? '?' + qs : ''));
  }

  function renderPagination(pag) {
    const pagEl = document.getElementById('pagination-container');
    if (!pagEl) return;
    if (!pag || !(Number(pag.total_items) > 0) || typeof window.AdminPagination === 'undefined') {
      pagEl.innerHTML = '';
      return;
    }
    if (typeof window.AdminPagination.renderFromResponse === 'function') {
      const meta = window.AdminPagination.renderFromResponse(pagEl, pag, {
        fallbackPerPage: perPage,
        onPageChange: function (p) {
          page = p;
          load();
          window.scrollTo({ top: 0, behavior: 'smooth' });
        },
        onPerPageChange: function (n) {
          perPage = n;
          page = 1;
          load();
        },
      });
      if (meta) {
        page = meta.currentPage;
        perPage = meta.perPage;
      }
      return;
    }
    window.AdminPagination.render(pagEl, {
      currentPage: Number(pag.page || page),
      totalPages: Number(pag.total_pages || 1),
      totalItems: Number(pag.total_items || 0),
      perPage: Number(pag.per_page || perPage),
      allowedPerPage: PER_PAGE_OPTIONS,
      onPageChange: function (p) {
        page = p;
        load();
        window.scrollTo({ top: 0, behavior: 'smooth' });
      },
      onPerPageChange: function (n) {
        perPage = n;
        page = 1;
        load();
      },
    });
  }

  async function load() {
    const url = (cfg.api || '/models/encuesta_model.php')
      + '?action=listar'
      + (ambito ? '&ambito=' + encodeURIComponent(ambito) : '')
      + '&page=' + encodeURIComponent(String(page))
      + '&per_page=' + encodeURIComponent(String(perPage));
    list.innerHTML = typeof buildSectionEmptyBlock === 'function'
      ? buildSectionEmptyBlock('Cargando encuestas...', 'fa-solid fa-spinner')
      : '<div class="section-empty-block" role="status"><p class="section-empty-block__text">Cargando encuestas...</p></div>';
    try {
      const r = await fetch(url, { credentials: 'same-origin' });
      const j = await r.json();
      if (!j.ok) {
        list.innerHTML = typeof buildSectionEmptyBlock === 'function'
          ? buildSectionEmptyBlock('No se pudieron cargar las encuestas.', 'fa-solid fa-triangle-exclamation')
          : '<p class="enc-empty">No se pudieron cargar las encuestas.</p>';
        renderPagination(null);
        return;
      }
      if (!j.data.length) {
        list.innerHTML = typeof buildSectionEmptyBlock === 'function'
          ? buildSectionEmptyBlock('No hay encuestas activas por ahora.', 'fa-solid fa-poll')
          : '<p class="enc-empty">No hay encuestas activas por ahora.</p>';
        renderPagination(j.pagination || null);
        syncUrl();
        return;
      }
      const base = (cfg.baseDetalle || '/encuesta').replace(/\/$/, '');
      list.innerHTML = j.data.map((row) => {
        const chip = row.ambito === 'portal' ? 'Sobre el portal' : 'Tema público';
        const desc = row.descripcion ? `<p class="enc-item__desc">${esc(row.descripcion)}</p>` : '';
        const thumbSrc = imgUrl(row.url_imagen);
        const thumb = thumbSrc
          ? `<div class="enc-item__thumb"><img src="${esc(thumbSrc)}" alt="" loading="lazy"></div>`
          : '';
        const noThumb = thumbSrc ? '' : ' enc-item--no-thumb';
        return `<a class="enc-item${noThumb}" href="${esc(base + '/' + row.slug)}">
          ${thumb}
          <div class="enc-item__body">
            <span class="enc-chip enc-chip--${esc(row.ambito)}">${esc(chip)}</span>
            <h2 class="enc-item__title">${esc(row.titulo)}</h2>
            ${desc}
          </div>
        </a>`;
      }).join('');
      renderPagination(j.pagination || null);
      syncUrl();
    } catch (e) {
      list.innerHTML = typeof buildSectionEmptyBlock === 'function'
        ? buildSectionEmptyBlock('Error de conexión.', 'fa-solid fa-wifi')
        : '<p class="enc-empty">Error de conexión.</p>';
      renderPagination(null);
    }
  }

  initFromUrl();
  load();
})();
