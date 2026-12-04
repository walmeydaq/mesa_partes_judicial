(function () {
  'use strict';

  var PER_PAGE = 4;

  function esc(s) {
    if (typeof escapeHtml === 'function') return escapeHtml(s);
    return String(s ?? '').replace(/[&<>"']/g, function (c) {
      return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
    });
  }

  function setBlockHtml(id, html) {
    var el = document.getElementById(id);
    if (el) el.innerHTML = html;
  }

  function emptyMsg(text) {
    return '<p class="home-portada-block__empty">' + esc(text) + '</p>';
  }

  function errorMsg(text) {
    return '<p class="home-portada-block__empty home-portada-block__empty--error">' + esc(text) + '</p>';
  }

  function renderCompactItem(opts) {
    var meta = opts.meta ? '<p class="home-portada-item__meta">' + esc(opts.meta) + '</p>' : '';
    var badge = opts.badge ? '<span class="home-portada-item__badge">' + esc(opts.badge) + '</span>' : '';
    return (
      '<a href="' + esc(opts.url) + '" class="home-portada-item">' +
        '<span class="home-portada-item__thumb">' +
          '<img src="' + esc(opts.img) + '" alt="" loading="lazy" decoding="async">' +
          badge +
        '</span>' +
        '<span class="home-portada-item__body">' +
          '<span class="home-portada-item__title">' + esc(opts.title) + '</span>' +
          meta +
        '</span>' +
      '</a>'
    );
  }

  function renderEmpleos(items) {
    if (!items.length) return emptyMsg('No hay vacantes publicadas por el momento.');
    return '<div class="home-portada-item-list">' + items.map(function (o) {
      var meta = [
        o.modalidad_label || '',
        o.empresa_nombre || o.nombre_comercial || '',
      ].filter(Boolean).join(' · ');
      return renderCompactItem({
        url: o.url || '#',
        img: o.url_imagen || '/img/imagen-no-disponible.webp',
        title: o.titulo || 'Vacante',
        meta: meta,
        badge: o.categoria_nombre || '',
      });
    }).join('') + '</div>';
  }

  function renderEventos(items) {
    if (!items.length) return emptyMsg('No hay eventos publicados por el momento.');
    return '<div class="home-portada-item-list">' + items.map(function (ev) {
      var meta = ev.fecha_label || '';
      if (ev.lugar) meta += (meta ? ' · ' : '') + ev.lugar;
      return renderCompactItem({
        url: ev.url || '#',
        img: ev.url_imagen || '/img/imagen-no-disponible.webp',
        title: ev.titulo || 'Evento',
        meta: meta,
        badge: ev.categoria_nombre || '',
      });
    }).join('') + '</div>';
  }

  function renderAlertas(items) {
    if (!items.length) return emptyMsg('No hay alertas publicadas por el momento.');
    return '<div class="home-portada-item-list">' + items.map(function (a) {
      var url = a.url || (a.slug
        ? '/alertas_ciudadanas/' + encodeURIComponent(String(a.slug))
        : '/alertas_ciudadanas/' + Number(a.id_alerta || 0));
      return renderCompactItem({
        url: url,
        img: a.url_imagen || '/img/imagen-no-disponible.webp',
        title: (a.descripcion || '').slice(0, 80) || 'Alerta',
        meta: a.fecha_publicacion_fmt || '',
        badge: a.tipo_label || '',
      });
    }).join('') + '</div>';
  }

  function fmtSorteoFecha(fechaFin) {
    var d = new Date(String(fechaFin).replace(' ', 'T'));
    if (Number.isNaN(d.getTime())) return String(fechaFin || '');
    return d.toLocaleString('es-PE', {
      day: '2-digit',
      month: '2-digit',
      year: 'numeric',
      hour: '2-digit',
      minute: '2-digit',
      hour12: true,
    });
  }

  function renderSorteos(data) {
    var now = Date.now();
    var activos = (data || [])
      .filter(function (s) {
        if (s.estado === 'finalizado') return false;
        var end = new Date(String(s.fecha_fin || '').replace(' ', 'T')).getTime();
        return !Number.isNaN(end) && end > now;
      })
      .sort(function (a, b) {
        var ea = new Date(String(a.fecha_fin || '').replace(' ', 'T')).getTime();
        var eb = new Date(String(b.fecha_fin || '').replace(' ', 'T')).getTime();
        return ea - eb;
      })
      .slice(0, PER_PAGE);

    if (!activos.length) return emptyMsg('No hay sorteos activos por el momento.');

    return '<div class="home-portada-item-list">' + activos.map(function (s) {
      var url = '/sorteo_detalle?token=' + encodeURIComponent(s.token_unico || '');
      return renderCompactItem({
        url: url,
        img: s.url_imagen_banner || '/img/imagen-no-disponible.webp',
        title: s.titulo || 'Sorteo',
        meta: 'Finaliza el ' + fmtSorteoFecha(s.fecha_fin),
        badge: 'Sorteo',
      });
    }).join('') + '</div>';
  }

  function renderGuia(items) {
    if (!items.length) return emptyMsg('Próximamente más puntos turísticos.');
    return '<div class="home-portada-item-list">' + items.map(function (g) {
      return renderCompactItem({
        url: g.url || '#',
        img: g.url_imagen || '/img/imagen-no-disponible.webp',
        title: g.nombre || 'Punto turístico',
        meta: g.tipo_label || '',
        badge: g.tipo_label || '',
      });
    }).join('') + '</div>';
  }

  function renderMarketplace(items) {
    if (!items.length) return emptyMsg('No hay productos publicados por el momento.');
    return '<div class="home-portada-item-list">' + items.map(function (p) {
      var meta = p.precio_label || '';
      if (p.distrito) meta += (meta ? ' · ' : '') + p.distrito;
      return renderCompactItem({
        url: p.url_publica || '/marketplace',
        img: p.imagen_principal_url || '/img/imagen-no-disponible.webp',
        title: p.titulo || 'Producto',
        meta: meta,
        badge: p.condicion_label || p.categoria_nombre || '',
      });
    }).join('') + '</div>';
  }

  function fetchJson(url) {
    return fetch(url, { credentials: 'same-origin' }).then(function (r) { return r.json(); });
  }

  function loadEmpleos() {
    return fetchJson('/models/oferta_trabajo_listar.php?per_page=' + PER_PAGE)
      .then(function (d) {
        if (!d.ok) {
          setBlockHtml('home-empleos-list', errorMsg('No se pudieron cargar las vacantes.'));
          return;
        }
        setBlockHtml('home-empleos-list', renderEmpleos(d.items || []));
      })
      .catch(function () {
        setBlockHtml('home-empleos-list', errorMsg('Error al cargar vacantes.'));
      });
  }

  function loadEventos() {
    return fetchJson('/models/evento_local_listar.php?per_page=' + PER_PAGE + '&orden=proximos')
      .then(function (d) {
        if (!d.ok) {
          setBlockHtml('home-eventos-list', errorMsg('No se pudieron cargar los eventos.'));
          return;
        }
        setBlockHtml('home-eventos-list', renderEventos(d.items || []));
      })
      .catch(function () {
        setBlockHtml('home-eventos-list', errorMsg('Error al cargar eventos.'));
      });
  }

  function loadAlertas() {
    return fetchJson('/models/alerta_ciudadana_listar.php?per_page=3&orden=recientes')
      .then(function (d) {
        if (!d.ok) {
          setBlockHtml('home-alertas-list', errorMsg('No se pudieron cargar las alertas.'));
          return;
        }
        setBlockHtml('home-alertas-list', renderAlertas(d.items || []));
      })
      .catch(function () {
        setBlockHtml('home-alertas-list', errorMsg('Error al cargar alertas.'));
      });
  }

  function loadSorteos() {
    return fetchJson('/models/sorteos_listar.php')
      .then(function (d) {
        if (!d.ok) {
          setBlockHtml('home-sorteos-list', errorMsg('No se pudieron cargar los sorteos.'));
          return;
        }
        setBlockHtml('home-sorteos-list', renderSorteos(d.data || []));
      })
      .catch(function () {
        setBlockHtml('home-sorteos-list', errorMsg('Error al cargar sorteos.'));
      });
  }

  function loadGuia() {
    return fetchJson('/models/guia_turistica_listar.php?per_page=' + PER_PAGE)
      .then(function (d) {
        if (!d.ok) {
          setBlockHtml('home-guia-list', errorMsg('No se pudieron cargar los puntos turísticos.'));
          return;
        }
        setBlockHtml('home-guia-list', renderGuia(d.items || []));
      })
      .catch(function () {
        setBlockHtml('home-guia-list', errorMsg('Error al cargar la guía turística.'));
      });
  }

  function loadMarketplace() {
    return fetchJson('/models/marketplace_public_model.php?action=listar&per_page=5&sort=recientes&dir=DESC')
      .then(function (d) {
        if (!d.ok) {
          setBlockHtml('home-marketplace-list', errorMsg(d.msg || 'No se pudieron cargar los productos.'));
          return;
        }
        setBlockHtml('home-marketplace-list', renderMarketplace(d.data || []));
      })
      .catch(function () {
        setBlockHtml('home-marketplace-list', errorMsg('Error al cargar productos del marketplace.'));
      });
  }

  function getPortadaHero() {
    return document.querySelector('.home-directorio-hero');
  }

  function getPortadaSection() {
    return document.querySelector('.home-section--portada-grid');
  }

  function getPageMaxScroll() {
    return Math.max(
      document.documentElement.scrollHeight,
      document.body ? document.body.scrollHeight : 0
    ) - window.innerHeight;
  }

  function getSnapY() {
    var hero = getPortadaHero();
    if (!hero) return 0;
    return Math.max(0, hero.offsetTop + hero.offsetHeight);
  }

  function getEffectiveSnapY() {
    return Math.min(getSnapY(), Math.max(0, getPageMaxScroll()));
  }

  function portadaSectionPinned() {
    var section = getPortadaSection();
    if (!section) return false;
    return section.getBoundingClientRect().top <= 8;
  }

  function isPortadaCollapsed() {
    var scrollY = window.scrollY || window.pageYOffset || 0;
    var snapY = getSnapY();
    if (scrollY >= snapY - 2) return true;
    var maxScroll = Math.max(0, getPageMaxScroll());
    if (maxScroll > 0 && scrollY >= maxScroll - 2) return true;
    return false;
  }

  window.homePortadaScroll = {
    getSnapY: getSnapY,
    getEffectiveSnapY: getEffectiveSnapY,
    isCollapsed: isPortadaCollapsed,
    portadaSectionPinned: portadaSectionPinned,
  };

  function isPortadaMobileViewport() {
    return !!(window.matchMedia && window.matchMedia('(max-width: 1024px)').matches);
  }

  function isRedSocialPage() {
    return !!(document.body && document.body.classList.contains('page-red-social'));
  }

  function initPortadaModules() {
    if (isPortadaMobileViewport()) return;
    if (!document.getElementById('home-block-empleos')) return;

    var loaders = [
      { id: 'home-block-empleos', load: loadEmpleos },
      { id: 'home-block-eventos', load: loadEventos },
      { id: 'home-block-alertas', load: loadAlertas },
      { id: 'home-block-marketplace', load: loadMarketplace },
      { id: 'home-block-sorteos', load: loadSorteos },
      { id: 'home-block-guia', load: loadGuia },
    ];

    function runWhenVisible(entry) {
      var el = entry.el;
      if (!el || el.getAttribute('data-portada-loaded') === '1') return;
      el.setAttribute('data-portada-loaded', '1');
      entry.load();
    }

    if (typeof IntersectionObserver === 'function') {
      var observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (obsEntry) {
          if (!obsEntry.isIntersecting) return;
          var target = obsEntry.target;
          var meta = target._portadaLoader;
          if (!meta) return;
          observer.unobserve(target);
          runWhenVisible(meta);
        });
      }, { root: null, rootMargin: '200px 0px', threshold: 0.01 });

      loaders.forEach(function (entry) {
        var el = document.getElementById(entry.id);
        if (!el) {
          entry.load();
          return;
        }
        entry.el = el;
        el._portadaLoader = entry;
        observer.observe(el);
      });
    } else {
      loaders.forEach(function (entry) {
        entry.load();
      });
    }

    initPortadaColumnScroll();
    initPortadaScrollButtons();
  }

  function initPortadaScrollButtons() {
    var downBtn = document.getElementById('btn-home-portada-down');
    var upBtn = document.getElementById('btn-home-portada-up');
    var hero = getPortadaHero();
    if (!downBtn && !upBtn) return;
    if (!hero && !isRedSocialPage()) return;

    function scrollToY(y) {
      window.scrollTo({ top: Math.max(0, y), behavior: 'smooth' });
      window.setTimeout(function () {
        if (typeof window.syncHomeHeaderScroll === 'function') {
          window.syncHomeHeaderScroll();
        }
        updateButtons();
      }, 380);
    }

    function updateButtons() {
      if (isRedSocialPage() || !hero) {
        if (downBtn) downBtn.hidden = true;
        if (upBtn) upBtn.hidden = true;
        return;
      }
      var collapsed = isPortadaCollapsed();
      if (downBtn) downBtn.hidden = collapsed;
      if (upBtn) upBtn.hidden = !collapsed;
    }

    if (downBtn) {
      downBtn.addEventListener('click', function () {
        scrollToY(getEffectiveSnapY());
      });
    }

    if (upBtn) {
      upBtn.addEventListener('click', function () {
        scrollToY(0);
      });
    }

    window.addEventListener('scroll', updateButtons, { passive: true });
    window.addEventListener('resize', updateButtons, { passive: true });
    document.querySelectorAll('.home-portada-grid__col, .home-portada-block__body--pub').forEach(function (el) {
      el.addEventListener('scroll', updateButtons, { passive: true });
    });
    updateButtons();
  }

  function getColumnScrollEl(col) {
    if (!col) return null;
    if (col.classList.contains('home-portada-grid__col--pub')) {
      return col.querySelector('.home-portada-block__body--pub') || col;
    }
    return col;
  }

  function resolveScrollContext(target) {
    var pubBody = target && target.closest ? target.closest('.home-portada-block__body--pub') : null;
    if (pubBody) {
      var pubCol = pubBody.closest('.home-portada-grid__col');
      return { col: pubCol, scrollEl: pubBody };
    }
    var col = target && target.closest ? target.closest('.home-portada-grid__col') : null;
    return { col: col, scrollEl: getColumnScrollEl(col) };
  }

  function canScroll(el, deltaY) {
    if (!el) return false;
    var max = el.scrollHeight - el.clientHeight;
    if (max <= 1) return false;
    if (deltaY < 0) return el.scrollTop > 0;
    return el.scrollTop < max - 1;
  }

  function initPortadaColumnScroll() {
    var grid = document.querySelector('.home-portada-grid--3col');
    if (!grid || grid.dataset.colScrollBound === '1') return;

    var hero = getPortadaHero();
    var redSocial = isRedSocialPage();
    if (!hero && !redSocial) return;
    grid.dataset.colScrollBound = '1';

    var snapping = false;
    var PORTADA_SNAP_VISIBLE = 0.4;

    function isDesktopColumns() {
      return !(window.matchMedia && window.matchMedia('(max-width: 991px)').matches);
    }

    function getPortadaVisibleRatio() {
      var section = getPortadaSection();
      if (!section) return 0;
      var rect = section.getBoundingClientRect();
      if (rect.height <= 0) return 0;
      var vh = window.innerHeight || document.documentElement.clientHeight || 0;
      var visibleTop = Math.max(rect.top, 0);
      var visibleBottom = Math.min(rect.bottom, vh);
      var visibleHeight = Math.max(0, visibleBottom - visibleTop);
      return visibleHeight / rect.height;
    }

    function shouldSnapPortada() {
      return !redSocial && getPortadaVisibleRatio() >= PORTADA_SNAP_VISIBLE;
    }

    function shouldIgnoreWheel(target) {
      if (!target || !target.closest) return false;
      return !!target.closest(
        '.modal, .pub-photo-viewer, .home-guia-mapa-modal, [role="dialog"], select, textarea, input, .mobile-drawer'
      );
    }

    function snapTo(y) {
      snapping = true;
      window.scrollTo(0, Math.max(0, y));
      requestAnimationFrame(function () {
        snapping = false;
        if (typeof window.syncHomeHeaderScroll === 'function') {
          window.syncHomeHeaderScroll();
        }
      });
    }

    function pageCanScroll(deltaY) {
      if (redSocial) return false;
      var scrollY = window.scrollY || window.pageYOffset || 0;
      var maxScroll = getPageMaxScroll();
      if (deltaY < 0) return scrollY > 0;
      return scrollY < maxScroll - 1;
    }

    document.addEventListener('wheel', function (e) {
      if (!isDesktopColumns() || snapping) return;
      if (Math.abs(e.deltaY) < Math.abs(e.deltaX)) return;
      if (shouldIgnoreWheel(e.target)) return;

      var deltaY = e.deltaY;
      var ctx = resolveScrollContext(e.target);
      var col = ctx.col;
      var scrollEl = ctx.scrollEl;
      var inGrid = !!(col && grid.contains(col));

      if (redSocial) {
        if (inGrid && scrollEl && canScroll(scrollEl, deltaY)) {
          e.preventDefault();
          scrollEl.scrollTop += deltaY;
        } else if (inGrid && scrollEl) {
          e.preventDefault();
        }
        return;
      }

      var columnMode = isPortadaCollapsed();

      if (deltaY > 0) {
        if (!columnMode) {
          e.preventDefault();
          if (shouldSnapPortada()) {
            snapTo(getEffectiveSnapY());
          } else {
            window.scrollBy(0, deltaY);
            if (shouldSnapPortada()) {
              snapTo(getEffectiveSnapY());
            } else if (typeof window.syncHomeHeaderScroll === 'function') {
              window.syncHomeHeaderScroll();
            }
          }
          return;
        }

        if (inGrid && scrollEl && canScroll(scrollEl, deltaY)) {
          e.preventDefault();
          scrollEl.scrollTop += deltaY;
          return;
        }

        if (inGrid && scrollEl && col && col.classList.contains('home-portada-grid__col--pub')) {
          return;
        }

        if (pageCanScroll(deltaY)) {
          e.preventDefault();
          window.scrollBy(0, deltaY);
        }
        return;
      }

      if (columnMode && inGrid && scrollEl && canScroll(scrollEl, deltaY)) {
        e.preventDefault();
        scrollEl.scrollTop += deltaY;
        return;
      }

      if (pageCanScroll(deltaY)) {
        e.preventDefault();
        window.scrollBy(0, deltaY);
        if (typeof window.syncHomeHeaderScroll === 'function') {
          window.syncHomeHeaderScroll();
        }
      }
    }, { passive: false, capture: true });
  }

  document.addEventListener('DOMContentLoaded', initPortadaModules);

  /** Mide la cabecera y fija --header-height (necesario con position:fixed en móvil). */
  function syncHeaderHeightVar() {
    var header = document.querySelector('header.site-header');
    if (!header) return;
    var h = Math.ceil(header.getBoundingClientRect().height || header.offsetHeight || 0);
    if (h > 0) {
      document.documentElement.style.setProperty('--header-height', h + 'px');
      document.body.style.setProperty('--header-height', h + 'px');
    }
  }

  if (document.body.classList.contains('page-red-social') || document.body.classList.contains('page-inicio')) {
    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', syncHeaderHeightVar);
    } else {
      syncHeaderHeightVar();
    }
    window.addEventListener('resize', syncHeaderHeightVar, { passive: true });
    if (document.fonts && document.fonts.ready) {
      document.fonts.ready.then(syncHeaderHeightVar).catch(function () {});
    }
  }
})();
