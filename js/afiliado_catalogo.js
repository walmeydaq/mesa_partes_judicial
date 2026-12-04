(function () {
  'use strict';

  var main = document.querySelector('.af-cat-page');
  if (!main) return;

  var slug = main.getAttribute('data-slug') || '';
  var apiList = '/models/afiliado_catalogo_listar.php?slug=' + encodeURIComponent(slug);
  var apiEstado = '/models/afiliado_catalogo_estado.php?slug=' + encodeURIComponent(slug);
  var allItems = [];
  var allCategorias = [];
  var cart = {};
  var estado = window.AF_CAT_ESTADO || { puede_enviar_pedido: false, estado_texto: '', pedido_activo: true };
  var imprimir = !!window.AF_CAT_IMPRIMIR;
  var pedidoActivo = main.getAttribute('data-pedido-activo') !== '0';
  var vistaCategorias = main.getAttribute('data-vista-categorias') === 'acordeon' ? 'acordeon' : 'combo';
  var openAccordionId = null;
  var idAfiliado = parseInt(main.getAttribute('data-id-afiliado') || '0', 10) || 0;
  var VISITA_CATALOGO_INTERVALO_MS = 5 * 60 * 1000;

  function formatVisitasLabel(count) {
    var n = Number(count) || 0;
    return n + ' visita' + (n === 1 ? '' : 's');
  }

  function visitaCatalogoStorageKey(id) {
    return 'catalogo_visita_' + id;
  }

  function visitaCatalogoRegistradaReciente(id) {
    try {
      var raw = sessionStorage.getItem(visitaCatalogoStorageKey(id));
      if (!raw) return false;
      var ts = Number(raw);
      return Number.isFinite(ts) && Date.now() - ts < VISITA_CATALOGO_INTERVALO_MS;
    } catch (e) {
      return false;
    }
  }

  function visitaCatalogoMarcarRegistrada(id) {
    try {
      sessionStorage.setItem(visitaCatalogoStorageKey(id), String(Date.now()));
    } catch (e) { /* ignore */ }
  }

  function actualizarContadorVisitasCatalogo(visitas) {
    var el = document.querySelector('#af-cat-visitas .af-cat-hero__visits-count');
    if (el) el.textContent = formatVisitasLabel(visitas);
  }

  function registrarVisitaCatalogo() {
    if (!idAfiliado || imprimir) return Promise.resolve();
    if (visitaCatalogoRegistradaReciente(idAfiliado)) return Promise.resolve();

    var fd = new FormData();
    fd.append('id_afiliado', String(idAfiliado));
    fd.append('csrf_token', window.CSRF_TOKEN || '');

    return fetch('/models/afiliado_catalogo_visita_registrar.php', {
      method: 'POST',
      body: fd,
      credentials: 'same-origin'
    })
      .then(function (r) { return r.json(); })
      .then(function (json) {
        if (!json.ok || typeof json.visitas === 'undefined') return;
        visitaCatalogoMarcarRegistrada(idAfiliado);
        actualizarContadorVisitasCatalogo(json.visitas);
      })
      .catch(function () { /* ignore */ });
  }

  function esc(s) {
    return String(s ?? '').replace(/[&<>"']/g, function (c) {
      return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
    });
  }

  function money(n) {
    return 'S/ ' + Number(n || 0).toFixed(2);
  }

  function renderItemCard(it) {
    var attrs = (it.atributos || []).slice(0, 2).map(function (a) {
      return esc(a.titulo) + ': ' + esc(a.valor);
    }).join(' · ');
    var addBtn = (!imprimir && pedidoActivo)
      ? '<button type="button" class="dir-btn dir-btn--gold small af-cat-add" data-id="' + it.id_item + '">Agregar</button>'
      : '';
    return '<article class="af-cat-card" data-id="' + it.id_item + '">' +
      (it.url_imagen
        ? '<div class="af-cat-card__media"><img class="af-cat-card__img" src="' + esc(it.url_imagen) + '" alt="' + esc(it.nombre) + '" loading="lazy"></div>'
        : '<div class="af-cat-card__ph"><i class="fas fa-box"></i></div>') +
      '<div class="af-cat-card__body">' +
      '<span class="af-cat-card__tipo">' + esc(it.tipo) + '</span>' +
      '<h3>' + esc(it.nombre) + '</h3>' +
      (attrs ? '<p class="af-cat-card__attrs">' + attrs + '</p>' : '') +
      (it.precio_label ? '<p class="af-cat-card__price">' + esc(it.precio_label) + '</p>' : '') +
      (it.descripcion ? '<p class="af-cat-card__desc">' + esc(it.descripcion) + '</p>' : '') +
      addBtn +
      '</div></article>';
  }

  function truncText(s, max) {
    s = String(s ?? '').trim();
    if (s.length <= max) return s;
    return s.slice(0, max - 1) + '…';
  }

  function renderPrintCard(it) {
    var attrs = (it.atributos || []).slice(0, 2).map(function (a) {
      return esc(a.titulo) + ': ' + esc(a.valor);
    }).join(' · ');
    var desc = it.descripcion ? truncText(it.descripcion, 72) : '';
    var img = it.url_imagen
      ? '<div class="af-cat-print-card__img-wrap"><img src="' + esc(it.url_imagen) + '" alt=""></div>'
      : '';
    return '<article class="af-cat-print-card' + (it.url_imagen ? '' : ' af-cat-print-card--no-img') + '">' +
      img +
      '<div class="af-cat-print-card__body">' +
      '<h3 class="af-cat-print-card__name">' + esc(it.nombre) + '</h3>' +
      (it.precio_label ? '<p class="af-cat-print-card__price">' + esc(it.precio_label) + '</p>' : '') +
      (attrs ? '<p class="af-cat-print-card__attrs">' + attrs + '</p>' : '') +
      (desc ? '<p class="af-cat-print-card__desc">' + esc(desc) + '</p>' : '') +
      '</div></article>';
  }

  function printCatalogSections() {
    var sections = allCategorias.map(function (c) {
      return { id: String(c.id_categoria), nombre: c.nombre };
    });
    if (allItems.some(function (it) { return !it.id_categoria; })) {
      sections.push({ id: 'sin-categoria', nombre: 'Sin categoría' });
    }
    if (!sections.length && allItems.length) {
      return [{ nombre: '', items: allItems }];
    }
    return sections.map(function (sec) {
      var items = allItems.filter(function (it) {
        if (sec.id === 'sin-categoria') return !it.id_categoria;
        return String(it.id_categoria || '') === String(sec.id);
      });
      return { nombre: sec.nombre, items: items };
    }).filter(function (sec) { return sec.items.length > 0; });
  }

  function renderPrintCatalog() {
    var container = document.getElementById('af-cat-print-sections');
    if (!container) return;

    var sections = printCatalogSections();
    if (!sections.length) {
      container.innerHTML = '<p class="af-cat-print-empty">Este catálogo aún no tiene productos o servicios.</p>';
      return;
    }

    container.innerHTML = sections.map(function (sec) {
      return '<section class="af-cat-print-section">' +
        (sec.nombre ? '<h2 class="af-cat-print-section__title">' + esc(sec.nombre) + '</h2>' : '') +
        '<div class="af-cat-print-grid">' + sec.items.map(renderPrintCard).join('') + '</div>' +
        '</section>';
    }).join('');
  }

  function triggerPrintWhenReady() {
    var root = document.getElementById('catalogo-print-area');
    if (!root) {
      setTimeout(function () { window.print(); }, 300);
      return;
    }
    var imgs = root.querySelectorAll('img');
    if (!imgs.length) {
      setTimeout(function () { window.print(); }, 350);
      return;
    }
    var pending = 0;
    var finished = false;
    function finish() {
      if (finished) return;
      finished = true;
      setTimeout(function () { window.print(); }, 250);
    }
    imgs.forEach(function (img) {
      if (img.complete) return;
      pending++;
      img.addEventListener('load', function () {
        pending--;
        if (pending <= 0) finish();
      });
      img.addEventListener('error', function () {
        pending--;
        if (pending <= 0) finish();
      });
    });
    if (pending <= 0) finish();
    setTimeout(finish, 3500);
  }

  function filteredItems() {
    var q = (document.getElementById('af-cat-search') || {}).value || '';
    q = q.trim().toLowerCase();
    var catEl = document.getElementById('af-cat-filtro-cat');
    var cat = vistaCategorias === 'combo' && catEl && !q ? catEl.value : '';
    var tipo = (document.getElementById('af-cat-filtro-tipo') || {}).value || '';
    return allItems.filter(function (it) {
      if (tipo && it.tipo !== tipo) return false;
      if (cat && String(it.id_categoria || '') !== String(cat)) return false;
      if (q) {
        var blob = (it.nombre + ' ' + (it.descripcion || '') + ' ' + (it.categoria_nombre || '')).toLowerCase();
        if (blob.indexOf(q) === -1) return false;
      }
      return true;
    });
  }

  function hasActiveSearch() {
    var q = (document.getElementById('af-cat-search') || {}).value || '';
    return q.trim() !== '';
  }

  function isVistaAcordeon() {
    return vistaCategorias === 'acordeon' && !imprimir && !hasActiveSearch();
  }

  function applyVistaMode() {
    var grid = document.getElementById('af-cat-grid');
    var accordion = document.getElementById('af-cat-accordion');
    var useAcordeon = isVistaAcordeon();
    if (grid) grid.hidden = useAcordeon;
    if (accordion) accordion.hidden = !useAcordeon;
    main.classList.toggle('af-cat-page--acordeon', useAcordeon);
    main.classList.toggle('af-cat-page--searching', hasActiveSearch());
  }

  function resetSearchView() {
    var grid = document.getElementById('af-cat-grid');
    if (!grid) return;
    grid.className = 'af-cat-grid';
    grid.innerHTML = '';
  }

  function renderGrid() {
    var items = filteredItems();
    var grid = document.getElementById('af-cat-grid');
    var empty = document.getElementById('af-cat-empty');
    if (!grid) return;
    grid.className = 'af-cat-grid';
    grid.innerHTML = items.map(renderItemCard).join('');
    if (empty) empty.hidden = items.length > 0;
    bindAddButtons();
  }

  function itemsForAccordionSection(catId) {
    var tipo = (document.getElementById('af-cat-filtro-tipo') || {}).value || '';
    return allItems.filter(function (it) {
      if (tipo && it.tipo !== tipo) return false;
      if (catId === 'sin-categoria') return !it.id_categoria;
      return String(it.id_categoria || '') === String(catId);
    });
  }

  function renderAccordion() {
    var accordion = document.getElementById('af-cat-accordion');
    var empty = document.getElementById('af-cat-empty');
    if (!accordion) return;

    var sections = allCategorias.map(function (c) {
      return { id: String(c.id_categoria), nombre: c.nombre };
    });
    if (allItems.some(function (it) { return !it.id_categoria; })) {
      sections.push({ id: 'sin-categoria', nombre: 'Sin categoría' });
    }

    var visibleCount = 0;
    var html = sections.map(function (sec) {
      var items = itemsForAccordionSection(sec.id);
      if (!items.length) return '';
      visibleCount++;
      var isOpen = openAccordionId === sec.id;
      return '<div class="af-cat-accordion__item' + (isOpen ? ' is-open' : '') + '" data-cat-id="' + esc(sec.id) + '">' +
        '<button type="button" class="af-cat-accordion__head" aria-expanded="' + (isOpen ? 'true' : 'false') + '">' +
        '<span class="af-cat-accordion__title">' + esc(sec.nombre) + '</span>' +
        '<span class="af-cat-accordion__count">' + items.length + '</span>' +
        '<i class="fas fa-chevron-down af-cat-accordion__icon" aria-hidden="true"></i>' +
        '</button>' +
        '<div class="af-cat-accordion__body' + (isOpen ? ' is-open' : '') + '">' +
        items.map(renderItemCard).join('') +
        '</div></div>';
    }).join('');

    accordion.innerHTML = html;
    if (empty) empty.hidden = visibleCount > 0;
    bindAddButtons();
  }

  function bindAccordionToggles() {
    var accordion = document.getElementById('af-cat-accordion');
    if (!accordion || accordion.dataset.toggleBound === '1') return;
    accordion.dataset.toggleBound = '1';
    accordion.addEventListener('click', function (e) {
      var btn = e.target.closest('.af-cat-accordion__head');
      if (!btn || !accordion.contains(btn)) return;
      var item = btn.closest('.af-cat-accordion__item');
      if (!item) return;
      var catId = item.getAttribute('data-cat-id');
      openAccordionId = openAccordionId === catId ? null : catId;
      renderAccordion();
    });
  }

  function renderCatalog() {
    if (imprimir) {
      renderPrintCatalog();
      return;
    }
    applyVistaMode();
    if (hasActiveSearch() || vistaCategorias === 'combo') {
      renderGrid();
    } else {
      resetSearchView();
      renderAccordion();
    }
  }

  function bindAddButtons() {
    document.querySelectorAll('.af-cat-add').forEach(function (btn) {
      if (btn.dataset.bound) return;
      btn.dataset.bound = '1';
      btn.addEventListener('click', function () {
        var id = parseInt(btn.getAttribute('data-id'), 10);
        var it = allItems.find(function (x) { return x.id_item === id; });
        if (!it) return;
        if (!cart[id]) cart[id] = { item: it, cantidad: 0 };
        cart[id].cantidad++;
        renderCart();
      });
    });
  }

  function renderCart() {
    if (!pedidoActivo) return;
    var list = document.getElementById('af-cat-cart-list');
    var totalEl = document.getElementById('af-cat-cart-total');
    if (!list) return;
    var keys = Object.keys(cart);
    var total = 0;
    var html = keys.map(function (k) {
      var c = cart[k];
      var sub = c.item.precio != null ? c.item.precio * c.cantidad : null;
      if (sub != null) total += sub;
      return '<li class="af-cat-cart__item">' +
        '<div><strong>' + esc(c.item.nombre) + '</strong><br>' +
        '<span class="af-cat-cart__qty">' +
        '<button type="button" data-act="minus" data-id="' + k + '">−</button>' +
        '<span>' + c.cantidad + '</span>' +
        '<button type="button" data-act="plus" data-id="' + k + '">+</button>' +
        '</span></div>' +
        (sub != null ? '<span>' + money(sub) + '</span>' : '') +
        '</li>';
    }).join('');
    list.innerHTML = html || '<li class="af-cat-cart__empty">Agrega ítems al pedido.</li>';
    if (totalEl) totalEl.textContent = money(total);
    list.querySelectorAll('button[data-act]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var id = btn.getAttribute('data-id');
        var act = btn.getAttribute('data-act');
        if (!cart[id]) return;
        if (act === 'plus') cart[id].cantidad++;
        else cart[id].cantidad--;
        if (cart[id].cantidad <= 0) delete cart[id];
        renderCart();
      });
    });
    updateWaButton();
  }

  function buildWaUrl(baseUrl) {
    var lineas = [];
    Object.keys(cart).forEach(function (k) {
      var c = cart[k];
      lineas.push({
        nombre: c.item.nombre,
        cantidad: c.cantidad,
        precio: c.item.precio
      });
    });
    if (!lineas.length) return '';
    var notas = (document.getElementById('af-cat-notas') || {}).value || '';
    var msg = buildWaMessage(lineas, notas);
    var phoneMatch = (baseUrl || '').match(/phone=([^&]+)/);
    if (!phoneMatch) return baseUrl;
    return 'https://api.whatsapp.com/send?phone=' + phoneMatch[1] + '&text=' + encodeURIComponent(msg);
  }

  function buildWaMessage(lineas, notas) {
    var nombre = document.querySelector('.af-cat-hero h1');
    var negocio = nombre ? nombre.textContent : 'su negocio';
    var msg = 'Hola, vi el catálogo de ' + negocio + ' y deseo realizar el siguiente pedido:\n\n';
    var total = 0;
    var tienePrecio = false;
    lineas.forEach(function (l) {
      var sub = l.precio != null ? l.precio * l.cantidad : null;
      if (sub != null) {
        tienePrecio = true;
        total += sub;
        msg += '• ' + l.cantidad + 'x ' + l.nombre + ' — S/ ' + sub.toFixed(2) + '\n';
      } else {
        msg += '• ' + l.cantidad + 'x ' + l.nombre + '\n';
      }
    });
    if (tienePrecio) msg += '\nTotal referencial: S/ ' + total.toFixed(2);
    notas = (notas || '').trim();
    if (notas) msg += '\nNotas: ' + notas;
    return msg;
  }

  function updateWaButton() {
    if (!pedidoActivo) return;
    var btn = document.getElementById('af-cat-btn-wa');
    var hint = document.getElementById('af-cat-wa-hint');
    if (!btn) return;
    var hasItems = Object.keys(cart).length > 0;
    var puede = estado.puede_enviar_pedido && hasItems;
    btn.disabled = !puede;
    if (hint) {
      if (!estado.pedido_activo) {
        hint.hidden = false;
        hint.textContent = 'Los pedidos por WhatsApp no están disponibles en este catálogo.';
      } else if (!estado.puede_enviar_pedido) {
        hint.hidden = false;
        hint.textContent = estado.estado_texto || 'Fuera de horario de atención';
      } else if (!hasItems) {
        hint.hidden = false;
        hint.textContent = 'Agrega productos al carrito.';
      } else {
        hint.hidden = true;
      }
    }
  }

  function refreshEstado() {
    fetch(apiEstado).then(function (r) { return r.json(); }).then(function (d) {
      if (!d.ok) return;
      estado.abierto = d.abierto;
      estado.pedido_activo = d.pedido_activo !== false;
      estado.puede_enviar_pedido = d.puede_enviar_pedido;
      estado.estado_texto = d.estado_texto;
      var el = document.getElementById('af-cat-estado-text');
      if (el) {
        el.textContent = d.estado_texto;
        el.className = 'af-cat-hero__status af-cat-hero__status--' + (d.abierto ? 'open' : 'closed');
      }
      updateWaButton();
    });
  }

  function loadCatalog() {
    fetch(apiList).then(function (r) { return r.json(); }).then(function (d) {
      if (!d.ok) {
        if (imprimir) {
          var sections = document.getElementById('af-cat-print-sections');
          if (sections) sections.innerHTML = '<p class="af-cat-print-empty">No se pudo cargar el catálogo.</p>';
        } else {
          var grid = document.getElementById('af-cat-grid');
          if (grid) grid.innerHTML = '<p class="af-cat-empty">No se pudo cargar el catálogo.</p>';
        }
        return;
      }
      allItems = d.items || [];
      allCategorias = d.categorias || [];
      if (d.config) {
        if (typeof d.config.pedido_activo === 'boolean') {
          pedidoActivo = d.config.pedido_activo;
          estado.pedido_activo = d.config.pedido_activo;
        }
        if (d.config.vista_categorias === 'acordeon' || d.config.vista_categorias === 'combo') {
          vistaCategorias = d.config.vista_categorias;
        }
      }
      if (typeof d.pedido_activo === 'boolean') {
        pedidoActivo = d.pedido_activo;
        estado.pedido_activo = d.pedido_activo;
      }
      var sel = document.getElementById('af-cat-filtro-cat');
      if (sel) {
        sel.innerHTML = '<option value="">Todas las categorías</option>' + allCategorias.map(function (c) {
          return '<option value="' + c.id_categoria + '">' + esc(c.nombre) + '</option>';
        }).join('');
      }
      window.AF_CAT_WA_BASE = d.whatsapp_url_base || '';
      renderCatalog();
      if (imprimir) triggerPrintWhenReady();
    }).catch(function () {
      if (imprimir) {
        var sectionsErr = document.getElementById('af-cat-print-sections');
        if (sectionsErr) sectionsErr.innerHTML = '<p class="af-cat-print-empty">Error de conexión al cargar el catálogo.</p>';
      } else {
        var gridErr = document.getElementById('af-cat-grid');
        if (gridErr) gridErr.innerHTML = '<p class="af-cat-empty">Error de conexión al cargar el catálogo.</p>';
      }
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    applyVistaMode();
    bindAccordionToggles();
    if (!imprimir) registrarVisitaCatalogo();
    loadCatalog();
    if (imprimir) return;

    ['af-cat-search', 'af-cat-filtro-cat', 'af-cat-filtro-tipo'].forEach(function (id) {
      var el = document.getElementById(id);
      if (!el) return;
      function onFilterChange() {
        if (id === 'af-cat-search' && vistaCategorias === 'acordeon' && !hasActiveSearch()) {
          openAccordionId = null;
        }
        renderCatalog();
      }
      el.addEventListener('input', onFilterChange);
      if (id === 'af-cat-search') {
        el.addEventListener('search', onFilterChange);
      }
      if (el.tagName === 'SELECT') {
        el.addEventListener('change', onFilterChange);
      }
    });

    var btnPdf = document.getElementById('af-cat-btn-pdf');
    if (btnPdf) {
      btnPdf.addEventListener('click', function () {
        var url = window.location.pathname + '?imprimir=1';
        window.open(url, '_blank', 'noopener');
      });
    }

    var btnQr = document.getElementById('af-cat-btn-qr');
    if (btnQr) {
      btnQr.addEventListener('click', function () {
        if (typeof window.openAfiliadoQr !== 'function') return;
        var s = String(btnQr.getAttribute('data-slug') || slug || '').replace(/^\/+|\/+$/g, '');
        var titulo = btnQr.getAttribute('data-titulo') || 'Catálogo';
        if (!s) return;
        window.openAfiliadoQr({
          kind: 'catalogo',
          slug: s,
          fileBase: s + '-catalogo',
          nombre: titulo,
          url: '/' + s + '/catalogo'
        });
      });
    }

    var btnWa = document.getElementById('af-cat-btn-wa');
    if (btnWa) {
      btnWa.addEventListener('click', function () {
        var url = buildWaUrl(window.AF_CAT_WA_BASE || '');
        if (url) window.open(url, '_blank', 'noopener');
      });
    }

    var notas = document.getElementById('af-cat-notas');
    if (notas) notas.addEventListener('input', updateWaButton);

    renderCart();
    setInterval(refreshEstado, 120000);
  });
})();
