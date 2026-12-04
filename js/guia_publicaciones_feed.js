(function () {
  'use strict';

  var API = '/models/directorio_publicacion_listar.php';
  var INICIO_COUNT = 3;
  var PAGE_SIZE = 15;
  var PER_PAGE_OPTIONS = (window.AdminPagination && window.AdminPagination.DEFAULT_ALLOWED)
    ? window.AdminPagination.DEFAULT_ALLOWED
    : [15, 25, 50, 100];

  function esc(s) {
    return window.escapeHtml ? window.escapeHtml(String(s ?? '')) : String(s ?? '').replace(/[&<>"']/g, function (c) {
      return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
    });
  }

  function renderPosts(container, items) {
    if (!container || !window.PubFeed) return;
    if (!items || !items.length) {
      container.innerHTML = '<p class="pub-feed__empty">Aún no hay publicaciones.</p>';
      return;
    }
    container.innerHTML = items.map(window.PubFeed.renderPost).join('');
    container.querySelectorAll('.pub-feed__card').forEach(function (card) {
      var id = card.getAttribute('data-id');
      var item = items.find(function (p) { return String(p.id_publicacion) === String(id); });
      if (item) {
        card.dataset.likes = String(item.likes || 0);
        card.dataset.comentarios = String(item.comentarios || 0);
        card.dataset.compartidos = String(item.compartidos || 0);
      }
      window.PubFeed.bindCard(card);
      window.PubFeed.initContentToggle(card);
    });
  }

  function fetchPublicaciones(idPunto, page, perPage) {
    return fetch(
      API + '?id_punto=' + encodeURIComponent(idPunto)
        + '&page=' + encodeURIComponent(page)
        + '&per_page=' + encodeURIComponent(perPage),
      { credentials: 'same-origin' }
    ).then(function (r) { return r.json(); });
  }

  function clearPagination(containerId) {
    var el = document.getElementById(containerId);
    if (el) el.innerHTML = '';
  }

  function renderPagination(containerId, json, handlers) {
    var container = document.getElementById(containerId);
    if (!container || typeof window.AdminPagination === 'undefined') return null;

    var fallbackPerPage = handlers.fallbackPerPage || PAGE_SIZE;
    var totalItems = Number(json.total_items ?? json.total ?? 0);
    var perPage = Number(json.per_page ?? json.limit ?? fallbackPerPage);
    var totalPages = Number(json.total_pages ?? (Math.ceil(totalItems / perPage) || 1));
    var currentPage = Number(json.page ?? 1);

    if (typeof window.AdminPagination.renderFromResponse === 'function') {
      return window.AdminPagination.renderFromResponse(container, json, handlers);
    }

    window.AdminPagination.render(container, {
      currentPage: currentPage,
      totalPages: totalPages,
      totalItems: totalItems,
      perPage: perPage,
      allowedPerPage: PER_PAGE_OPTIONS,
      onPageChange: handlers.onPageChange,
      onPerPageChange: handlers.onPerPageChange,
    });
    return { currentPage: currentPage, perPage: perPage, totalPages: totalPages, totalItems: totalItems };
  }

  function setInicioPubVisible(show) {
    var block = document.getElementById('guia-inicio-pub-block');
    var col = block ? block.closest('.afiliado-inicio-grid__col--pub') : null;
    if (block) block.hidden = !show;
    if (col) col.hidden = !show;
  }

  function loadInicioPreview(idPunto, puedePublicar) {
    var container = document.getElementById('guia-inicio-pub-feed');
    if (!container) return;

    fetchPublicaciones(idPunto, 1, INICIO_COUNT)
      .then(function (d) {
        if (!d.ok) {
          container.innerHTML = '<p class="pub-feed__empty">No se pudieron cargar las publicaciones.</p>';
          setInicioPubVisible(true);
          return;
        }
        var items = d.items || [];
        if (!items.length) {
          if (puedePublicar) {
            setInicioPubVisible(true);
            container.innerHTML = '<p class="pub-feed__empty">Aún no hay publicaciones.</p>';
            return;
          }
          setInicioPubVisible(false);
          return;
        }
        setInicioPubVisible(true);
        renderPosts(container, items);
      })
      .catch(function () {
        container.innerHTML = '<p class="pub-feed__empty">No se pudieron cargar las publicaciones.</p>';
        setInicioPubVisible(true);
      });
  }

  function initTabFeed(idPunto) {
    var container = document.getElementById('guia-pub-feed');
    if (!container) return function () {};

    var currentPage = 1;
    var perPage = PAGE_SIZE;

    function loadPage(page) {
      currentPage = page || 1;
      container.innerHTML = '<p class="pub-feed__loading"><i class="fas fa-spinner fa-spin" aria-hidden="true"></i> Cargando publicaciones…</p>';

      fetchPublicaciones(idPunto, currentPage, perPage)
        .then(function (d) {
          if (!d.ok) {
            container.innerHTML = '<p class="pub-feed__empty">No se pudieron cargar las publicaciones.</p>';
            clearPagination('guia-pub-pagination');
            return;
          }
          var items = d.items || [];
          currentPage = Number(d.page ?? currentPage);
          perPage = Number(d.per_page ?? perPage);

          if (!items.length) {
            container.innerHTML = '<p class="pub-feed__empty">Aún no hay publicaciones.</p>';
          } else {
            renderPosts(container, items);
            if (window.PubFeed && typeof window.PubFeed.refreshContentToggles === 'function') {
              requestAnimationFrame(function () {
                window.PubFeed.refreshContentToggles(container);
              });
            }
          }

          renderPagination('guia-pub-pagination', {
            page: currentPage,
            per_page: perPage,
            total: d.total_items ?? d.total ?? 0,
            total_items: d.total_items ?? d.total ?? 0,
            total_pages: d.total_pages ?? 1,
          }, {
            fallbackPerPage: perPage,
            onPageChange: function (p) { loadPage(p); },
            onPerPageChange: function (n) {
              perPage = n;
              loadPage(1);
            },
          });

          if (currentPage > 1) {
            var panel = document.getElementById('guia-panel-publicaciones');
            if (panel) {
              panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
          }
        })
        .catch(function () {
          container.innerHTML = '<p class="pub-feed__empty">No se pudieron cargar las publicaciones.</p>';
          clearPagination('guia-pub-pagination');
        });
    }

    loadPage(1);
    return loadPage;
  }

  window.initGuiaPublicacionesFeed = function (punto) {
    if (!punto || !punto.id_punto || !window.PubFeed) return;
    var puedePublicar = !!punto.puede_publicar;
    if (puedePublicar) {
      setInicioPubVisible(true);
    }
    var reloadTabFeed = initTabFeed(punto.id_punto);
    loadInicioPreview(punto.id_punto, puedePublicar);
    if (puedePublicar && typeof window.initGuiaPublicacionComposer === 'function') {
      window.initGuiaPublicacionComposer(punto, {
        onPublished: function () {
          reloadTabFeed(1);
          loadInicioPreview(punto.id_punto, true);
        },
      });
    }
  };
})();
