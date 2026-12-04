(function () {
  'use strict';

  var root = document.getElementById('noticias-page');
  if (!root) return;

  var listEl = document.getElementById('noticias-list');
  var pagEl = document.getElementById('pagination-container') || document.getElementById('noticias-pagination');
  var form = document.getElementById('noticias-filter-form');
  var qInput = document.getElementById('noticias-q');
  var catSelect = document.getElementById('noticias-categoria');

  function emptyBlock(msg, icon) {
    return typeof buildSectionEmptyBlock === 'function'
      ? buildSectionEmptyBlock(msg, icon)
      : '<div class="section-empty-block" role="status"><p class="section-empty-block__text">' + String(msg || '') + '</p></div>';
  }

  var PER_PAGE_OPTIONS = (window.AdminPagination && window.AdminPagination.DEFAULT_ALLOWED)
    ? window.AdminPagination.DEFAULT_ALLOWED.slice()
    : [15, 25, 50, 100];

  var API_LIKE = '/models/directorio_publicacion_like.php';
  var API_COM_LIST = '/models/directorio_publicacion_comentario_listar.php';
  var API_COM_SAVE = '/models/directorio_publicacion_comentario_guardar.php';
  var API_SHARE = '/models/directorio_publicacion_compartir.php';
  var API_REPORT = '/models/directorio_publicacion_reportar.php';

  var state = {
    page: 1,
    perPage: PER_PAGE_OPTIONS[0] || 15,
    q: root.getAttribute('data-q') || '',
    categoria: root.getAttribute('data-categoria') || '',
  };

  function esc(s) {
    return window.escapeHtml
      ? window.escapeHtml(String(s ?? ''))
      : String(s ?? '').replace(/[&<>"']/g, function (c) {
          return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
        });
  }

  function requireLogin() {
    var redir = encodeURIComponent(window.location.pathname + window.location.search + window.location.hash);
    window.location.href = '/login?redir=' + redir;
  }

  function csrfFd(extra) {
    var fd = extra || new FormData();
    fd.append('csrf_token', window.CSRF_TOKEN || '');
    return fd;
  }

  function excerpt(text, n) {
    var t = String(text || '').replace(/\s+/g, ' ').trim();
    if (t.length <= n) return t;
    return t.slice(0, n).trim() + '…';
  }

  function formatVisitasLabel(n) {
    n = parseInt(n, 10) || 0;
    return n + ' visita' + (n === 1 ? '' : 's');
  }

  function renderMoreMenu() {
    if (!window.PUB_REPORTES_ACTIVO) return '';
    return (
      '<div class="noticias-card__more">' +
        '<button type="button" class="noticias-card__more-btn" data-action="more" aria-label="Más opciones" aria-haspopup="menu" aria-expanded="false">' +
          '<i class="fa-solid fa-ellipsis" aria-hidden="true"></i>' +
        '</button>' +
        '<div class="noticias-card__more-menu" role="menu" hidden>' +
          '<button type="button" class="noticias-card__more-item" role="menuitem" data-action="report">' +
            '<i class="fa-regular fa-flag" aria-hidden="true"></i> Reportar' +
          '</button>' +
        '</div>' +
      '</div>'
    );
  }

  function renderCard(item) {
    var id = item.id_publicacion;
    var url = item.noticia_url || ('/noticias/' + encodeURIComponent(item.slug || ''));
    var liked = !!item.usuario_dio_like;
    var likeClass = liked ? ' is-liked' : '';
    var likeIcon = liked ? 'fa-solid' : 'fa-regular';
    var media = item.imagen
      ? '<a class="noticias-card__media" href="' + esc(url) + '"><img src="' + esc(item.imagen) + '" alt="" loading="lazy"></a>'
      : '<a class="noticias-card__media noticias-card__media--empty" href="' + esc(url) + '">Sin imagen</a>';
    var cat = item.categoria_nombre
      ? '<span class="noticias-card__cat">' + esc(item.categoria_nombre) + '</span>'
      : '';
    return (
      '<article class="noticias-card" data-id="' + esc(id) + '"' +
        ' data-href="' + esc(url) + '"' +
        ' data-likes="' + esc(item.likes || 0) + '"' +
        ' data-comentarios="' + esc(item.comentarios || 0) + '"' +
        ' data-compartidos="' + esc(item.compartidos || 0) + '"' +
        ' data-share-url="' + esc(item.share_url || url) + '"' +
        ' tabindex="0" role="link" aria-label="' + esc(item.titulo || 'Ver noticia') + '">' +
        media +
        '<div class="noticias-card__body">' +
          '<div class="noticias-card__top">' +
            cat +
            renderMoreMenu() +
          '</div>' +
          '<h2 class="noticias-card__title"><a href="' + esc(url) + '">' + esc(item.titulo || 'Sin título') + '</a></h2>' +
          '<p class="noticias-card__excerpt"><a href="' + esc(url) + '">' + esc(excerpt(item.contenido, 160)) + '</a></p>' +
          '<p class="noticias-card__meta">' +
            '<span>' + esc(item.autor_display || '') +
            (item.fecha_relativa ? ' · ' + esc(item.fecha_relativa) : '') +
            '</span>' +
            '<span class="noticias-card__visits">' +
              '<i class="fa-regular fa-eye" aria-hidden="true"></i> ' +
              esc(formatVisitasLabel(item.visitas)) +
            '</span>' +
          '</p>' +
          '<div class="noticias-card__stats">' +
            '<span data-stat="likes">' + (item.likes > 0 ? esc(item.likes) + ' Me gusta' : '') + '</span>' +
            '<span data-stat="comentarios">' + (item.comentarios > 0 ? esc(item.comentarios) + ' comentarios' : '') + '</span>' +
          '</div>' +
          '<div class="noticias-card__actions" role="group" aria-label="Acciones">' +
            '<button type="button" class="noticias-card__action' + likeClass + '" data-action="like" aria-pressed="' + (liked ? 'true' : 'false') + '">' +
              '<i class="' + likeIcon + ' fa-thumbs-up" aria-hidden="true"></i> Me gusta' +
            '</button>' +
            '<button type="button" class="noticias-card__action" data-action="comment">' +
              '<i class="fa-regular fa-comment" aria-hidden="true"></i> Comentar' +
            '</button>' +
            '<button type="button" class="noticias-card__action" data-action="share">' +
              '<i class="fa-solid fa-share" aria-hidden="true"></i> Compartir' +
            '</button>' +
            '<a class="noticias-card__more-link" href="' + esc(url) + '">' +
              'Leer más <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>' +
            '</a>' +
          '</div>' +
        '</div>' +
        '<div class="noticias-card__comments" hidden>' +
          '<div class="noticias-card__comments-list"></div>' +
          (window.userIsLoggedIn
            ? '<form class="noticias-card__comment-form">' +
                '<input type="text" maxlength="500" placeholder="Escribe un comentario..." aria-label="Comentario">' +
                '<button type="submit">Enviar</button>' +
              '</form>'
            : '<p class="noticias-card__comments-login"><a href="/login?redir=' + encodeURIComponent(window.location.pathname + window.location.search) + '">Inicia sesión</a> para comentar.</p>') +
        '</div>' +
      '</article>'
    );
  }

  function updateStats(card) {
    var likes = parseInt(card.dataset.likes || '0', 10);
    var comentarios = parseInt(card.dataset.comentarios || '0', 10);
    var likesEl = card.querySelector('[data-stat="likes"]');
    var comEl = card.querySelector('[data-stat="comentarios"]');
    if (likesEl) likesEl.textContent = likes > 0 ? likes + ' Me gusta' : '';
    if (comEl) comEl.textContent = comentarios > 0 ? comentarios + ' comentarios' : '';
  }

  function syncLikeUi(card, liked, likes) {
    card.dataset.likes = String(likes);
    var btn = card.querySelector('[data-action="like"]');
    if (btn) {
      btn.classList.toggle('is-liked', !!liked);
      btn.setAttribute('aria-pressed', liked ? 'true' : 'false');
      var icon = btn.querySelector('i');
      if (icon) {
        icon.className = (liked ? 'fa-solid' : 'fa-regular') + ' fa-thumbs-up';
      }
    }
    updateStats(card);
  }

  function loadComments(card, id) {
    var list = card.querySelector('.noticias-card__comments-list');
    if (!list) return;
    fetch(API_COM_LIST + '?id_publicacion=' + encodeURIComponent(id), { credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (!d.ok) return;
        var items = d.items || d.data || [];
        list.innerHTML = items.map(function (c) {
          return '<div class="noticias-card__comment"><strong>' + esc(c.autor || '') + '</strong> ' +
            '<span class="noticias-card__comment-time">' + esc(c.fecha_relativa || '') + '</span>' +
            '<p>' + esc(c.comentario || '') + '</p></div>';
        }).join('') || '<p class="noticias-card__comments-empty">Sé el primero en comentar.</p>';
      });
  }

  function shareUrl(url) {
    if (navigator.share) {
      return navigator.share({ title: document.title, url: url }).catch(function () {});
    }
    if (navigator.clipboard && navigator.clipboard.writeText) {
      return navigator.clipboard.writeText(url).then(function () {
        alert('Enlace copiado');
      });
    }
    prompt('Copia el enlace:', url);
    return Promise.resolve();
  }

  function ensureReportModal() {
    var modal = document.getElementById('pub-report-modal');
    if (modal) return modal;
    modal = document.createElement('div');
    modal.id = 'pub-report-modal';
    modal.className = 'pub-report-modal';
    modal.hidden = true;
    modal.innerHTML =
      '<div class="pub-report-modal__backdrop" data-close="1"></div>' +
      '<div class="pub-report-modal__dialog" role="dialog" aria-labelledby="pub-report-title" aria-modal="true">' +
        '<h3 id="pub-report-title">Reportar noticia</h3>' +
        '<form id="pub-report-form">' +
          '<label for="pub-report-motivo">Motivo</label>' +
          '<select id="pub-report-motivo" name="motivo" required>' +
            '<option value="contenido_inapropiado">Contenido inapropiado</option>' +
            '<option value="spam">Spam</option>' +
            '<option value="odio">Odio o acoso</option>' +
            '<option value="desinformacion">Desinformación</option>' +
            '<option value="otro">Otro</option>' +
          '</select>' +
          '<label for="pub-report-comentario">Comentario (opcional)</label>' +
          '<textarea id="pub-report-comentario" name="comentario" rows="3" maxlength="500" placeholder="Cuéntanos más…"></textarea>' +
          '<div class="pub-report-modal__actions">' +
            '<button type="button" class="pub-report-modal__cancel" data-close="1">Cancelar</button>' +
            '<button type="submit" class="pub-report-modal__submit">Enviar reporte</button>' +
          '</div>' +
        '</form>' +
      '</div>';
    document.body.appendChild(modal);
    modal.addEventListener('click', function (e) {
      if (e.target && e.target.getAttribute('data-close') === '1') {
        modal.hidden = true;
      }
    });
    return modal;
  }

  function openReportModal(id) {
    if (!window.userIsLoggedIn) { requireLogin(); return; }
    var modal = ensureReportModal();
    var form = document.getElementById('pub-report-form');
    if (!form) return;
    form.reset();
    form.dataset.pubId = String(id);
    modal.hidden = false;
    if (!form.dataset.bound) {
      form.dataset.bound = '1';
      form.addEventListener('submit', function (e) {
        e.preventDefault();
        var pubId = parseInt(form.dataset.pubId || '0', 10);
        if (!pubId) return;
        var fd = csrfFd();
        fd.append('id_publicacion', String(pubId));
        fd.append('motivo', document.getElementById('pub-report-motivo').value);
        fd.append('comentario', document.getElementById('pub-report-comentario').value);
        fetch(API_REPORT, { method: 'POST', body: fd, credentials: 'same-origin' })
          .then(function (r) { return r.json(); })
          .then(function (d) {
            if (!d.ok) {
              alert(d.error || d.msg || 'No se pudo enviar el reporte');
              return;
            }
            modal.hidden = true;
            alert(d.msg || 'Reporte enviado');
          })
          .catch(function () { alert('No se pudo enviar el reporte'); });
      });
    }
  }

  function closeAllMoreMenus(except) {
    document.querySelectorAll('.noticias-card__more.is-open').forEach(function (wrap) {
      if (except && wrap === except) return;
      wrap.classList.remove('is-open');
      var menu = wrap.querySelector('.noticias-card__more-menu');
      var btn = wrap.querySelector('.noticias-card__more-btn');
      if (menu) menu.hidden = true;
      if (btn) btn.setAttribute('aria-expanded', 'false');
    });
  }

  function bindCard(card) {
    var id = parseInt(card.getAttribute('data-id'), 10);
    if (!id) return;

    function openDetail(e) {
      var url = card.getAttribute('data-href') || card.getAttribute('data-share-url') || '';
      if (!url) return;
      if (e && (e.ctrlKey || e.metaKey || e.shiftKey || e.altKey || e.button === 1)) {
        window.open(url, '_blank', 'noopener');
        return;
      }
      window.location.href = url;
    }

    card.addEventListener('click', function (e) {
      if (e.defaultPrevented) return;
      // Acciones / enlaces / formularios: no navegar como tarjeta
      if (e.target.closest(
        'a, button, input, textarea, select, label, form,' +
        ' .noticias-card__actions, .noticias-card__comments, .noticias-card__more'
      )) {
        return;
      }
      openDetail(e);
    });

    card.addEventListener('keydown', function (e) {
      if (e.key !== 'Enter' && e.key !== ' ') return;
      if (e.target !== card) return;
      e.preventDefault();
      openDetail(e);
    });

    card.querySelector('[data-action="like"]')?.addEventListener('click', function (e) {
      e.preventDefault();
      if (!window.userIsLoggedIn) { requireLogin(); return; }
      var fd = csrfFd();
      fd.append('id_publicacion', String(id));
      fetch(API_LIKE, { method: 'POST', body: fd, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (d) {
          if (!d.ok) {
            alert(d.error || d.msg || 'No se pudo actualizar Me gusta');
            return;
          }
          syncLikeUi(card, d.liked, d.likes);
        })
        .catch(function () { alert('No se pudo actualizar Me gusta'); });
    });

    card.querySelector('[data-action="comment"]')?.addEventListener('click', function (e) {
      e.preventDefault();
      var panel = card.querySelector('.noticias-card__comments');
      if (!panel) return;
      var open = panel.hasAttribute('hidden');
      if (open) {
        panel.removeAttribute('hidden');
        loadComments(card, id);
      } else {
        panel.setAttribute('hidden', '');
      }
    });

    card.querySelector('[data-action="share"]')?.addEventListener('click', function (e) {
      e.preventDefault();
      if (!window.userIsLoggedIn) { requireLogin(); return; }
      var fd = csrfFd();
      fd.append('id_publicacion', String(id));
      fetch(API_SHARE, { method: 'POST', body: fd, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (d) {
          if (!d.ok) {
            alert(d.error || d.msg || 'No se pudo compartir');
            return;
          }
          card.dataset.compartidos = String(d.compartidos || 0);
          var url = d.share_url || card.dataset.shareUrl || window.location.href;
          if (url.indexOf('http') !== 0) {
            url = window.location.origin + (url.charAt(0) === '/' ? url : '/' + url);
          }
          return shareUrl(url);
        })
        .catch(function () { alert('No se pudo compartir'); });
    });

    card.querySelector('[data-action="more"]')?.addEventListener('click', function (e) {
      e.preventDefault();
      e.stopPropagation();
      var wrap = card.querySelector('.noticias-card__more');
      if (!wrap) return;
      var willOpen = !wrap.classList.contains('is-open');
      closeAllMoreMenus();
      if (willOpen) {
        wrap.classList.add('is-open');
        var menu = wrap.querySelector('.noticias-card__more-menu');
        var btn = wrap.querySelector('.noticias-card__more-btn');
        if (menu) menu.hidden = false;
        if (btn) btn.setAttribute('aria-expanded', 'true');
      }
    });

    card.querySelector('[data-action="report"]')?.addEventListener('click', function (e) {
      e.preventDefault();
      e.stopPropagation();
      closeAllMoreMenus();
      openReportModal(id);
    });

    card.querySelector('.noticias-card__comment-form')?.addEventListener('submit', function (e) {
      e.preventDefault();
      if (!window.userIsLoggedIn) { requireLogin(); return; }
      var input = card.querySelector('.noticias-card__comment-form input');
      var text = (input && input.value || '').trim();
      if (!text) return;
      var fd = csrfFd();
      fd.append('id_publicacion', String(id));
      fd.append('comentario', text);
      fetch(API_COM_SAVE, { method: 'POST', body: fd, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (d) {
          if (!d.ok) {
            alert(d.error || d.msg || 'No se pudo comentar');
            return;
          }
          if (input) input.value = '';
          card.dataset.comentarios = String(d.comentarios || 0);
          updateStats(card);
          loadComments(card, id);
        })
        .catch(function () { alert('No se pudo comentar'); });
    });
  }

  function renderPagination(pag) {
    if (!pagEl) return;
    if (!pag || !(Number(pag.total_items) > 0) || typeof window.AdminPagination === 'undefined') {
      pagEl.innerHTML = '';
      return;
    }
    if (typeof window.AdminPagination.renderFromResponse === 'function') {
      var meta = window.AdminPagination.renderFromResponse(pagEl, pag, {
        fallbackPerPage: state.perPage,
        onPageChange: function (p) {
          state.page = p;
          load();
          window.scrollTo({ top: 0, behavior: 'smooth' });
        },
        onPerPageChange: function (n) {
          state.perPage = n;
          state.page = 1;
          load();
        },
      });
      if (meta) {
        state.page = meta.currentPage;
        state.perPage = meta.perPage;
      }
      return;
    }
    window.AdminPagination.render(pagEl, {
      currentPage: Number(pag.page || state.page),
      totalPages: Number(pag.total_pages || 1),
      totalItems: Number(pag.total_items || 0),
      perPage: Number(pag.per_page || state.perPage),
      allowedPerPage: PER_PAGE_OPTIONS,
      onPageChange: function (p) {
        state.page = p;
        load();
        window.scrollTo({ top: 0, behavior: 'smooth' });
      },
      onPerPageChange: function (n) {
        state.perPage = n;
        state.page = 1;
        load();
      },
    });
  }

  function syncUrl() {
    var params = new URLSearchParams();
    if (state.q) params.set('q', state.q);
    if (state.categoria) params.set('categoria', state.categoria);
    if (state.page > 1) params.set('page', String(state.page));
    if (state.perPage && state.perPage !== (PER_PAGE_OPTIONS[0] || 15)) {
      params.set('per_page', String(state.perPage));
    }
    var qs = params.toString();
    var next = window.location.pathname + (qs ? '?' + qs : '');
    window.history.replaceState({}, '', next);
  }

  function load() {
    if (listEl) {
      listEl.innerHTML = emptyBlock('Cargando noticias...', 'fa-solid fa-spinner');
    }
    if (pagEl) pagEl.innerHTML = '';

    var params = new URLSearchParams({
      page: String(state.page),
      per_page: String(state.perPage),
    });
    if (state.q) params.set('q', state.q);
    if (state.categoria) params.set('categoria_slug', state.categoria);

    fetch('/models/noticias_listar.php?' + params.toString(), { credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (!d.ok) throw new Error(d.msg || 'Error');
        var items = d.data || [];
        if (listEl) {
          if (!items.length) {
            listEl.innerHTML = emptyBlock('No hay noticias con estos filtros.', 'fa-solid fa-newspaper');
          } else {
            listEl.innerHTML = items.map(renderCard).join('');
            listEl.querySelectorAll('.noticias-card').forEach(bindCard);
          }
        }
        renderPagination(d.pagination);
        syncUrl();
      })
      .catch(function () {
        if (listEl) {
          listEl.innerHTML = emptyBlock('No se pudieron cargar las noticias.', 'fa-solid fa-triangle-exclamation');
        }
        if (pagEl) pagEl.innerHTML = '';
      });
  }

  if (form) {
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      state.q = (qInput && qInput.value || '').trim();
      state.categoria = (catSelect && catSelect.value) || '';
      state.page = 1;
      load();
    });
  }

  document.addEventListener('click', function (e) {
    if (!e.target.closest('.noticias-card__more')) {
      closeAllMoreMenus();
    }
  });

  var urlParams = new URLSearchParams(window.location.search);
  var pageFromUrl = parseInt(urlParams.get('page') || '1', 10);
  if (pageFromUrl > 1) state.page = pageFromUrl;
  var perFromUrl = parseInt(urlParams.get('per_page') || '0', 10);
  if (perFromUrl && PER_PAGE_OPTIONS.indexOf(perFromUrl) !== -1) {
    state.perPage = perFromUrl;
  }

  load();
})();
