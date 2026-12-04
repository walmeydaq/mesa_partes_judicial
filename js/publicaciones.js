(function () {
  'use strict';

  var API_LIST = '/models/directorio_publicacion_listar.php';
  var API_LIKE = '/models/directorio_publicacion_like.php';
  var API_COM_LIST = '/models/directorio_publicacion_comentario_listar.php';
  var API_COM_SAVE = '/models/directorio_publicacion_comentario_guardar.php';
  var API_SHARE = '/models/directorio_publicacion_compartir.php';
  var API_REPORT = '/models/directorio_publicacion_reportar.php';

  function esc(s) {
    return window.escapeHtml ? window.escapeHtml(String(s ?? '')) : String(s ?? '').replace(/[&<>"']/g, function (c) {
      return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
    });
  }

  function requireLogin() {
    var redir = encodeURIComponent(window.location.pathname + window.location.search + window.location.hash);
    window.location.href = '/login?redir=' + redir;
  }

  /**
   * Lazy nativo falla en contenedores con overflow (columna Red Social / portada)
   * en Safari/iOS y algunos Chromium: la imagen no carga al hacer scroll interno.
   */
  function feedImageLoadingAttr() {
    if (document.body.classList.contains('page-red-social')) {
      return ' loading="eager"';
    }
    var scrollBody = document.querySelector('.home-portada-block__body--pub');
    if (scrollBody && window.matchMedia && window.matchMedia('(min-width: 992px)').matches) {
      return ' loading="eager"';
    }
    return ' loading="lazy"';
  }

  function csrfFd(extra) {
    var fd = extra || new FormData();
    fd.append('csrf_token', window.CSRF_TOKEN || '');
    return fd;
  }

  var CONTENT_CLAMP_LINES = 3;

  function renderContent(text) {
    var html = esc(text).replace(/\n/g, '<br>');
    return (
      '<div class="pub-feed__content-wrap pub-feed__content-wrap--clamp">' +
        '<p class="pub-feed__content">' + html + '</p>' +
        '<button type="button" class="pub-feed__toggle-text" hidden aria-expanded="false">Ver más...</button>' +
      '</div>'
    );
  }

  function contentExceedsLines(content, maxLines) {
    var wrap = content.closest('.pub-feed__content-wrap');
    if (!wrap) return false;

    wrap.classList.remove('pub-feed__content-wrap--clamp');
    var style = window.getComputedStyle(content);
    var lineHeight = parseFloat(style.lineHeight);
    if (!Number.isFinite(lineHeight) || lineHeight <= 0) {
      lineHeight = parseFloat(style.fontSize) * 1.35;
    }
    var fullHeight = content.scrollHeight;
    wrap.classList.add('pub-feed__content-wrap--clamp');

    return fullHeight > lineHeight * maxLines + 1;
  }

  function initContentToggle(card) {
    var wrap = card.querySelector('.pub-feed__content-wrap');
    if (!wrap) return;
    var content = wrap.querySelector('.pub-feed__content');
    var btn = wrap.querySelector('.pub-feed__toggle-text');
    if (!content || !btn) return;

    var measure = function () {
      wrap.classList.add('pub-feed__content-wrap--clamp');
      wrap.classList.remove('pub-feed__content-wrap--expanded');
      btn.hidden = true;

      if (!contentExceedsLines(content, CONTENT_CLAMP_LINES)) {
        wrap.classList.remove('pub-feed__content-wrap--clamp');
        btn.hidden = true;
        return;
      }
      wrap.classList.add('pub-feed__content-wrap--clamp');
      btn.hidden = false;
      btn.textContent = 'Ver más...';
      btn.setAttribute('aria-expanded', 'false');
    };

    if (wrap.dataset.toggleInit !== '1') {
      wrap.dataset.toggleInit = '1';
      btn.addEventListener('click', function () {
        var expanded = !wrap.classList.contains('pub-feed__content-wrap--expanded');
        wrap.classList.toggle('pub-feed__content-wrap--expanded', expanded);
        wrap.classList.toggle('pub-feed__content-wrap--clamp', !expanded);
        btn.textContent = expanded ? 'Ver menos...' : 'Ver más...';
        btn.setAttribute('aria-expanded', expanded ? 'true' : 'false');
      });
    }

    requestAnimationFrame(function () {
      requestAnimationFrame(measure);
    });
  }

  function refreshContentToggles(container) {
    if (!container) return;
    container.querySelectorAll('.pub-feed__card').forEach(initContentToggle);
  }

  function renderAuthorHead(p) {
    var authorName = esc(p.nombre_comercial || p.autor_display || '');
    var verified = p.verificado
      ? '<span class="pub-feed__verified" title="Verificado" aria-label="Verificado"><i class="fa-solid fa-check" aria-hidden="true"></i></span>'
      : '';
    if (p.afiliado_url) {
      return (
        '<div class="pub-feed__author-row">' +
          '<a href="' + esc(p.afiliado_url) + '" class="pub-feed__author">' + authorName + '</a>' +
          verified +
        '</div>'
      );
    }
    return (
      '<div class="pub-feed__author-row">' +
        '<span class="pub-feed__author">' + authorName + '</span>' +
        verified +
      '</div>'
    );
  }

  function resetMoreMenuPosition(menu) {
    if (!menu) return;
    menu.style.position = '';
    menu.style.top = '';
    menu.style.left = '';
    menu.style.right = '';
    menu.style.bottom = '';
    menu.style.zIndex = '';
    menu.classList.remove('pub-feed__more-menu--fixed');
  }

  function positionMoreMenu(wrap) {
    if (!wrap) return;
    var menu = wrap.querySelector('.pub-feed__more-menu');
    var btn = wrap.querySelector('.pub-feed__more-btn');
    if (!menu || !btn) return;

    // En el visor fullscreen el absolute queda en otro stacking context
    // (debajo de la columna de la imagen). Usamos fixed anclado al botón.
    if (!wrap.closest('#pub-photo-viewer')) {
      resetMoreMenuPosition(menu);
      return;
    }

    menu.classList.add('pub-feed__more-menu--fixed');
    menu.style.position = 'fixed';
    menu.style.right = 'auto';
    menu.style.bottom = 'auto';
    menu.style.zIndex = '10100';
    menu.hidden = false;

    var btnRect = btn.getBoundingClientRect();
    var menuWidth = Math.max(menu.offsetWidth || 220, 220);
    var menuHeight = menu.offsetHeight || 48;
    var gap = 4;
    var left = btnRect.right - menuWidth;
    var top = btnRect.bottom + gap;

    if (left < 8) left = 8;
    if (left + menuWidth > window.innerWidth - 8) {
      left = Math.max(8, window.innerWidth - menuWidth - 8);
    }
    if (top + menuHeight > window.innerHeight - 8) {
      top = Math.max(8, btnRect.top - menuHeight - gap);
    }

    menu.style.left = Math.round(left) + 'px';
    menu.style.top = Math.round(top) + 'px';
  }

  function closeAllMoreMenus(except) {
    document.querySelectorAll('.pub-feed__more.is-open').forEach(function (wrap) {
      if (except && wrap === except) return;
      wrap.classList.remove('is-open');
      var menu = wrap.querySelector('.pub-feed__more-menu');
      var btn = wrap.querySelector('.pub-feed__more-btn');
      if (menu) {
        menu.hidden = true;
        resetMoreMenuPosition(menu);
      }
      if (btn) btn.setAttribute('aria-expanded', 'false');
    });
  }

  function setMoreMenuOpen(wrap, open) {
    if (!wrap) return;
    var menu = wrap.querySelector('.pub-feed__more-menu');
    var btn = wrap.querySelector('.pub-feed__more-btn');
    wrap.classList.toggle('is-open', !!open);
    if (menu) menu.hidden = !open;
    if (btn) btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    if (open) {
      positionMoreMenu(wrap);
    } else if (menu) {
      resetMoreMenuPosition(menu);
    }
  }

  function cardFromMoreEl(el) {
    if (!el) return null;
    var card = el.closest('.pub-feed__card');
    if (card) return card;
    if (el.closest('#pub-photo-viewer') && photoViewerState.card) return photoViewerState.card;
    return null;
  }

  function onDocumentMoreClick(e) {
    var moreBtn = e.target && e.target.closest ? e.target.closest('[data-action="more"]') : null;
    if (moreBtn) {
      e.preventDefault();
      var wrap = moreBtn.closest('.pub-feed__more');
      var willOpen = wrap && !wrap.classList.contains('is-open');
      closeAllMoreMenus();
      if (willOpen) setMoreMenuOpen(wrap, true);
      return;
    }

    var reportBtn = e.target && e.target.closest ? e.target.closest('.pub-feed__more-menu [data-action="report"]') : null;
    if (reportBtn) {
      e.preventDefault();
      closeAllMoreMenus();
      var card = cardFromMoreEl(reportBtn);
      var id = card ? parseInt(card.getAttribute('data-id'), 10) : 0;
      if (!id) return;
      openReportModal(card, id);
      return;
    }

    if (e.target && e.target.closest && e.target.closest('.pub-feed__more-menu')) {
      return;
    }

    closeAllMoreMenus();
  }

  function initMoreMenus() {
    if (document.documentElement.dataset.pubMoreGlobal === '1') return;
    document.documentElement.dataset.pubMoreGlobal = '1';
    document.addEventListener('click', onDocumentMoreClick);
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') closeAllMoreMenus();
    });
    window.addEventListener('resize', function () {
      var open = document.querySelector('.pub-feed__more.is-open');
      if (open) positionMoreMenu(open);
    });
  }

  function renderMoreMenuItems() {
    var items = [];
    if (window.PUB_REPORTES_ACTIVO) {
      items.push(
        '<button type="button" class="pub-feed__more-item" role="menuitem" data-action="report">' +
          '<i class="fa-regular fa-flag" aria-hidden="true"></i> Reportar publicación' +
        '</button>'
      );
    }
    return items.join('');
  }

  function renderMoreMenu() {
    var items = renderMoreMenuItems();
    if (!items) return '';
    return (
      '<div class="pub-feed__more">' +
        '<button type="button" class="pub-feed__more-btn" data-action="more" aria-label="Más opciones" aria-haspopup="menu" aria-expanded="false">' +
          '<i class="fa-solid fa-ellipsis" aria-hidden="true"></i>' +
        '</button>' +
        '<div class="pub-feed__more-menu" role="menu" hidden>' + items + '</div>' +
      '</div>'
    );
  }

  function renderAvatarInner(p) {
    var src = String(p.logotipo || '').trim();
    var tieneFoto = p.tiene_foto === true || p.tiene_foto === 1 || p.tiene_foto === '1';
    if (!tieneFoto && src) {
      tieneFoto = src.indexOf('imagen-no-disponible') === -1
        && src.indexOf('no-image') === -1
        && !/default\.(jpg|jpeg|png|webp)(\?|$)/i.test(src);
    }
    if (tieneFoto && src) {
      return '<img src="' + esc(src) + '" alt="" loading="lazy" width="44">';
    }
    var fromApi = String(p.avatar_inicial || '').trim();
    var name = String(p.nombre_comercial || p.autor_display || p.autor_nombre || '?').trim();
    var initial = (fromApi || name.charAt(0) || '?').toUpperCase();
    return '<span class="pub-feed__avatar-initial" aria-hidden="true">' + esc(initial) + '</span>';
  }

  function renderPost(p) {
    var liked = p.usuario_dio_like ? ' pub-feed__action--liked' : '';
    var heartIcon = p.usuario_dio_like ? 'fa-solid' : 'fa-regular';
    var isNoticia = p.tipo_contenido === 'noticia';
    var avatarHtml = renderAvatarInner(p);
    var headAvatar = p.afiliado_url
      ? '<a href="' + esc(p.afiliado_url) + '" class="pub-feed__avatar">' + avatarHtml + '</a>'
      : '<span class="pub-feed__avatar">' + avatarHtml + '</span>';
    var catBadge = isNoticia && p.categoria_nombre
      ? '<span class="pub-feed__cat-badge">' + esc(p.categoria_nombre) + '</span>'
      : '';
    var titleHtml = isNoticia && p.titulo
      ? (p.noticia_url
          ? '<h3 class="pub-feed__noticia-title"><a href="' + esc(p.noticia_url) + '">' + esc(p.titulo) + '</a></h3>'
          : '<h3 class="pub-feed__noticia-title">' + esc(p.titulo) + '</h3>')
      : '';
    var readMore = isNoticia && p.noticia_url
      ? '<a class="pub-feed__noticia-link" href="' + esc(p.noticia_url) + '">Leer noticia</a>'
      : '';
    var cardClass = 'pub-feed__card' + (isNoticia ? ' pub-feed__card--noticia' : '');
    return (
      '<article class="' + cardClass + '" id="pub-' + esc(p.id_publicacion) + '" data-id="' + esc(p.id_publicacion) + '" data-tipo="' + esc(p.tipo_contenido || 'social') + '">' +
        '<header class="pub-feed__head">' +
          headAvatar +
          '<div class="pub-feed__head-text">' +
            renderAuthorHead(p) +
            '<div class="pub-feed__meta-row">' +
              '<time class="pub-feed__time">' + esc(p.fecha_relativa) + '</time>' +
              catBadge +
            '</div>' +
          '</div>' +
          renderMoreMenu() +
        '</header>' +
        '<div class="pub-feed__body">' +
          titleHtml +
          renderContent(p.contenido) +
          readMore +
          (p.imagen
            ? '<a href="' + esc(p.imagen) + '" class="pub-feed__media" data-action="view-photo" aria-label="Ver imagen en pantalla completa">' +
                '<img src="' + esc(p.imagen) + '" alt="" decoding="async"' + feedImageLoadingAttr() + '>' +
              '</a>'
            : '') +
        '</div>' +
        '<div class="pub-feed__stats">' +
          (p.likes > 0 ? '<span class="pub-feed__stat"><i class="fa-solid fa-thumbs-up"></i> ' + esc(p.likes) + '</span>' : '') +
          (p.comentarios > 0 ? '<span class="pub-feed__stat">' + esc(p.comentarios) + ' comentarios</span>' : '') +
          (p.compartidos > 0 ? '<span class="pub-feed__stat">' + esc(p.compartidos) + ' compartidos</span>' : '') +
        '</div>' +
        '<div class="pub-feed__actions" role="group" aria-label="Acciones de la publicación">' +
          '<button type="button" class="pub-feed__action pub-feed__action--like' + liked + '" data-action="like">' +
            '<i class="' + heartIcon + ' fa-thumbs-up"></i> Me gusta</button>' +
          '<button type="button" class="pub-feed__action" data-action="comment"><i class="fa-regular fa-comment"></i> Comentar</button>' +
          '<button type="button" class="pub-feed__action" data-action="share"><i class="fa-solid fa-share"></i> Compartir</button>' +
        '</div>' +
        '<div class="pub-feed__comments" hidden>' +
          '<div class="pub-feed__comments-list"></div>' +
          (window.userIsLoggedIn
            ? '<form class="pub-feed__comment-form">' +
                '<input type="text" maxlength="500" placeholder="Escribe un comentario..." aria-label="Comentario">' +
                '<button type="submit" class="pub-feed__comment-submit">Enviar</button>' +
              '</form>'
            : '<p class="pub-feed__comments-login"><a href="/login?redir=' + encodeURIComponent(window.location.pathname + window.location.search) + '">Inicia sesión</a> para comentar.</p>') +
        '</div>' +
      '</article>'
    );
  }

  function updateStats(card, data) {
    var stats = card.querySelector('.pub-feed__stats');
    if (!stats) return;
    var parts = [];
    if (data.likes > 0) parts.push('<span class="pub-feed__stat"><i class="fa-solid fa-thumbs-up"></i> ' + esc(data.likes) + '</span>');
    if (data.comentarios > 0) parts.push('<span class="pub-feed__stat">' + esc(data.comentarios) + ' comentarios</span>');
    if (data.compartidos > 0) parts.push('<span class="pub-feed__stat">' + esc(data.compartidos) + ' compartidos</span>');
    stats.innerHTML = parts.join('');
  }

  function renderCommentsHtml(items) {
    return (items || []).map(function (c) {
      return '<div class="pub-feed__comment"><strong>' + esc(c.autor) + '</strong> ' +
        '<span class="pub-feed__comment-time">' + esc(c.fecha_relativa) + '</span>' +
        '<p>' + esc(c.comentario) + '</p></div>';
    }).join('') || '<p class="pub-feed__comments-empty">Sé el primero en comentar.</p>';
  }

  function loadComments(card, id) {
    var list = card.querySelector('.pub-feed__comments-list');
    if (!list) return;
    fetch(API_COM_LIST + '?id_publicacion=' + encodeURIComponent(id))
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (!d.ok) return;
        list.innerHTML = renderCommentsHtml(d.items);
      });
  }

  var photoViewerState = {
    card: null,
    id: 0,
    prevOverflow: '',
    prevOverflowHtml: '',
  };

  function syncCardLikeUi(card, liked, likes) {
    if (!card) return;
    var btn = card.querySelector('[data-action="like"]');
    if (btn) {
      btn.classList.toggle('pub-feed__action--liked', !!liked);
      var icon = btn.querySelector('i');
      if (icon) icon.className = (liked ? 'fa-solid' : 'fa-regular') + ' fa-thumbs-up';
    }
    card.dataset.likes = String(likes);
    updateStats(card, {
      likes: likes,
      comentarios: parseInt(card.dataset.comentarios || '0', 10),
      compartidos: parseInt(card.dataset.compartidos || '0', 10),
    });
  }

  function syncViewerLikeUi(liked, likes, comentarios, compartidos) {
    var viewer = document.getElementById('pub-photo-viewer');
    if (!viewer || viewer.hidden) return;
    var btn = viewer.querySelector('[data-viewer-action="like"]');
    if (btn) {
      btn.classList.toggle('pub-feed__action--liked', !!liked);
      var icon = btn.querySelector('i');
      if (icon) icon.className = (liked ? 'fa-solid' : 'fa-regular') + ' fa-thumbs-up';
    }
    syncViewerStats(viewer, {
      likes: likes,
      comentarios: comentarios,
      compartidos: compartidos,
    });
  }

  function postJson(url, fd) {
    return fetch(url, { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function (r) {
        return r.json().then(function (d) {
          return { httpOk: r.ok, status: r.status, data: d || {} };
        }).catch(function () {
          return { httpOk: false, status: r.status, data: { ok: false, error: 'Respuesta inválida del servidor' } };
        });
      });
  }

  function handleActionError(d, fallback) {
    var msg = (d && (d.error || d.msg)) || fallback || 'No se pudo completar la acción';
    if (msg.indexOf('sesión') >= 0 || msg.indexOf('iniciar sesión') >= 0) {
      requireLogin();
      return;
    }
    alert(msg);
  }

  function sharePublicationUrl(url) {
    if (!url) return Promise.resolve(false);
    if (navigator.share) {
      return navigator.share({ title: document.title, url: url })
        .then(function () { return true; })
        .catch(function () { return false; });
    }
    if (navigator.clipboard && navigator.clipboard.writeText) {
      return navigator.clipboard.writeText(url)
        .then(function () {
          alert('Enlace copiado al portapapeles');
          return true;
        })
        .catch(function () {
          prompt('Copia este enlace:', url);
          return false;
        });
    }
    prompt('Copia este enlace:', url);
    return Promise.resolve(false);
  }

  function syncViewerStats(viewer, data) {
    if (!viewer) return;
    var stats = viewer.querySelector('.pub-photo-viewer__stats');
    if (!stats) return;
    var parts = [];
    if (data.likes > 0) parts.push('<span class="pub-feed__stat"><i class="fa-solid fa-thumbs-up"></i> ' + esc(data.likes) + '</span>');
    if (data.comentarios > 0) parts.push('<span class="pub-feed__stat">' + esc(data.comentarios) + ' comentarios</span>');
    if (data.compartidos > 0) parts.push('<span class="pub-feed__stat">' + esc(data.compartidos) + ' compartidos</span>');
    stats.innerHTML = parts.join('');
  }

  function loadViewerComments(viewer, id) {
    var list = viewer.querySelector('.pub-photo-viewer__comments-list');
    if (!list) return;
    list.innerHTML = '<p class="pub-feed__comments-empty">Cargando comentarios…</p>';
    fetch(API_COM_LIST + '?id_publicacion=' + encodeURIComponent(id))
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (!d.ok) return;
        list.innerHTML = renderCommentsHtml(d.items);
      })
      .catch(function () {
        list.innerHTML = '<p class="pub-feed__comments-empty">No se pudieron cargar los comentarios.</p>';
      });
  }

  function closePhotoViewer() {
    var viewer = document.getElementById('pub-photo-viewer');
    if (!viewer || viewer.hidden) return;
    closeAllMoreMenus();
    viewer.hidden = true;
    document.documentElement.style.overflow = photoViewerState.prevOverflowHtml || '';
    document.body.style.overflow = photoViewerState.prevOverflow || '';
    photoViewerState.card = null;
    photoViewerState.id = 0;
    document.removeEventListener('keydown', onPhotoViewerKeydown);
  }

  function onPhotoViewerKeydown(e) {
    if (e.key === 'Escape') closePhotoViewer();
  }

  function ensurePhotoViewer() {
    var viewer = document.getElementById('pub-photo-viewer');
    if (viewer) return viewer;

    viewer = document.createElement('div');
    viewer.id = 'pub-photo-viewer';
    viewer.className = 'pub-photo-viewer';
    viewer.hidden = true;
    viewer.setAttribute('role', 'dialog');
    viewer.setAttribute('aria-modal', 'true');
    viewer.setAttribute('aria-label', 'Publicación en pantalla completa');
    viewer.innerHTML =
      '<div class="pub-photo-viewer__stage">' +
        '<button type="button" class="pub-photo-viewer__close" data-close="1" aria-label="Cerrar">' +
          '<i class="fa-solid fa-xmark" aria-hidden="true"></i>' +
        '</button>' +
        '<div class="pub-photo-viewer__image-wrap">' +
          '<img class="pub-photo-viewer__image" src="" alt="">' +
        '</div>' +
      '</div>' +
      '<aside class="pub-photo-viewer__sidebar">' +
        '<header class="pub-photo-viewer__head"></header>' +
        '<div class="pub-photo-viewer__scroll">' +
          '<div class="pub-photo-viewer__body"></div>' +
          '<div class="pub-photo-viewer__stats pub-feed__stats"></div>' +
          '<div class="pub-photo-viewer__actions pub-feed__actions" role="group" aria-label="Acciones de la publicación">' +
            '<button type="button" class="pub-feed__action pub-feed__action--like" data-viewer-action="like">' +
              '<i class="fa-regular fa-thumbs-up"></i> Me gusta</button>' +
            '<button type="button" class="pub-feed__action" data-viewer-action="comment">' +
              '<i class="fa-regular fa-comment"></i> Comentar</button>' +
            '<button type="button" class="pub-feed__action" data-viewer-action="share">' +
              '<i class="fa-solid fa-share"></i> Compartir</button>' +
          '</div>' +
          '<div class="pub-photo-viewer__comments-list"></div>' +
        '</div>' +
        '<div class="pub-photo-viewer__composer"></div>' +
      '</aside>';

    document.body.appendChild(viewer);

    viewer.addEventListener('click', function (e) {
      var closeEl = e.target && e.target.closest ? e.target.closest('[data-close="1"]') : null;
      if (e.target === viewer || closeEl) {
        closePhotoViewer();
      }
    });

    viewer.querySelector('[data-viewer-action="like"]')?.addEventListener('click', function () {
      if (!window.userIsLoggedIn) { requireLogin(); return; }
      var card = photoViewerState.card;
      var id = photoViewerState.id;
      if (!id) return;
      var fd = csrfFd();
      fd.append('id_publicacion', String(id));
      postJson(API_LIKE, fd)
        .then(function (res) {
          var d = res.data;
          if (!d.ok) {
            handleActionError(d, 'No se pudo actualizar Me gusta');
            return;
          }
          syncCardLikeUi(card, d.liked, d.likes);
          syncViewerLikeUi(
            d.liked,
            d.likes,
            parseInt((card && card.dataset.comentarios) || '0', 10),
            parseInt((card && card.dataset.compartidos) || '0', 10)
          );
        })
        .catch(function () {
          alert('No se pudo actualizar Me gusta');
        });
    });

    viewer.querySelector('[data-viewer-action="comment"]')?.addEventListener('click', function () {
      var input = viewer.querySelector('.pub-photo-viewer__composer input');
      if (input) {
        input.focus();
        return;
      }
      if (!window.userIsLoggedIn) requireLogin();
    });

    viewer.querySelector('[data-viewer-action="share"]')?.addEventListener('click', function () {
      if (!window.userIsLoggedIn) { requireLogin(); return; }
      var card = photoViewerState.card;
      var id = photoViewerState.id;
      if (!id) return;
      var fd = csrfFd();
      fd.append('id_publicacion', String(id));
      postJson(API_SHARE, fd)
        .then(function (res) {
          var d = res.data;
          if (!d.ok) {
            handleActionError(d, 'No se pudo compartir');
            return;
          }
          if (card) card.dataset.compartidos = String(d.compartidos);
          var likes = parseInt((card && card.dataset.likes) || '0', 10);
          var comentarios = parseInt((card && card.dataset.comentarios) || '0', 10);
          if (card) {
            updateStats(card, { likes: likes, comentarios: comentarios, compartidos: d.compartidos });
          }
          syncViewerStats(viewer, { likes: likes, comentarios: comentarios, compartidos: d.compartidos });
          var url = d.share_url || (window.location.origin + '/?pub=' + id + '#pub-' + id);
          return sharePublicationUrl(url);
        })
        .catch(function () {
          alert('No se pudo compartir');
        });
    });

    return viewer;
  }

  function openPhotoViewer(card) {
    if (!card) return;
    var id = parseInt(card.getAttribute('data-id'), 10);
    var media = card.querySelector('.pub-feed__media img');
    if (!id || !media) return;

    var viewer = ensurePhotoViewer();
    var img = viewer.querySelector('.pub-photo-viewer__image');
    var head = viewer.querySelector('.pub-photo-viewer__head');
    var body = viewer.querySelector('.pub-photo-viewer__body');
    var composer = viewer.querySelector('.pub-photo-viewer__composer');
    var likeBtn = viewer.querySelector('[data-viewer-action="like"]');

    photoViewerState.card = card;
    photoViewerState.id = id;
    photoViewerState.prevOverflow = document.body.style.overflow;
    photoViewerState.prevOverflowHtml = document.documentElement.style.overflow;

    if (img) {
      img.src = media.getAttribute('src') || '';
      img.alt = media.getAttribute('alt') || 'Imagen de la publicación';
    }

    var headSrc = card.querySelector('.pub-feed__head');
    if (head && headSrc) head.innerHTML = headSrc.innerHTML;

    var contentSrc = card.querySelector('.pub-feed__content-wrap');
    if (body) {
      body.innerHTML = contentSrc ? contentSrc.outerHTML : '';
      var clampWrap = body.querySelector('.pub-feed__content-wrap');
      if (clampWrap) {
        clampWrap.classList.remove('pub-feed__content-wrap--expanded');
        clampWrap.classList.add('pub-feed__content-wrap--clamp');
        delete clampWrap.dataset.toggleInit;
        var toggleBtn = clampWrap.querySelector('.pub-feed__toggle-text');
        if (toggleBtn) {
          toggleBtn.hidden = true;
          toggleBtn.textContent = 'Ver más...';
          toggleBtn.setAttribute('aria-expanded', 'false');
        }
      }
      initContentToggle(body);
    }

    var liked = !!(card.querySelector('.pub-feed__action--like') &&
      card.querySelector('.pub-feed__action--like').classList.contains('pub-feed__action--liked'));
    if (likeBtn) {
      likeBtn.classList.toggle('pub-feed__action--liked', liked);
      var icon = likeBtn.querySelector('i');
      if (icon) icon.className = (liked ? 'fa-solid' : 'fa-regular') + ' fa-thumbs-up';
    }

    syncViewerStats(viewer, {
      likes: parseInt(card.dataset.likes || '0', 10),
      comentarios: parseInt(card.dataset.comentarios || '0', 10),
      compartidos: parseInt(card.dataset.compartidos || '0', 10),
    });

    if (composer) {
      if (window.userIsLoggedIn) {
        composer.innerHTML =
          '<form class="pub-feed__comment-form pub-photo-viewer__comment-form">' +
            '<input type="text" maxlength="500" placeholder="Escribe un comentario..." aria-label="Comentario">' +
            '<button type="submit" class="pub-feed__comment-submit">Enviar</button>' +
          '</form>';
        var form = composer.querySelector('form');
        form?.addEventListener('submit', function (e) {
          e.preventDefault();
          if (!window.userIsLoggedIn) { requireLogin(); return; }
          var input = form.querySelector('input');
          var text = (input && input.value || '').trim();
          if (!text) return;
          var fd = csrfFd();
          fd.append('id_publicacion', String(id));
          fd.append('comentario', text);
          fetch(API_COM_SAVE, { method: 'POST', body: fd, credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (d) {
              if (!d.ok) {
                alert(d.error || 'No se pudo comentar');
                if (d.error && d.error.indexOf('sesión') >= 0) requireLogin();
                return;
              }
              if (input) input.value = '';
              if (card) card.dataset.comentarios = String(d.comentarios);
              loadViewerComments(viewer, id);
              loadComments(card, id);
              var likes = parseInt((card && card.dataset.likes) || '0', 10);
              var compartidos = parseInt((card && card.dataset.compartidos) || '0', 10);
              if (card) {
                updateStats(card, { likes: likes, comentarios: d.comentarios, compartidos: compartidos });
              }
              syncViewerStats(viewer, { likes: likes, comentarios: d.comentarios, compartidos: compartidos });
            });
        });
      } else {
        composer.innerHTML =
          '<p class="pub-feed__comments-login"><a href="/login?redir=' +
          encodeURIComponent(window.location.pathname + window.location.search) +
          '">Inicia sesión</a> para comentar.</p>';
      }
    }

    loadViewerComments(viewer, id);
    viewer.hidden = false;
    document.documentElement.style.overflow = 'hidden';
    document.body.style.overflow = 'hidden';
    document.addEventListener('keydown', onPhotoViewerKeydown);
    viewer.querySelector('.pub-photo-viewer__close')?.focus();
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
        '<h3 id="pub-report-title">Reportar publicación</h3>' +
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

  function openReportModal(card, id) {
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
              if (d.error && d.error.indexOf('sesión') >= 0) requireLogin();
              return;
            }
            modal.hidden = true;
            alert(d.msg || 'Reporte enviado');
            if (d.auto_oculto && card && card.parentNode) {
              card.parentNode.removeChild(card);
            }
          })
          .catch(function () {
            alert('No se pudo enviar el reporte');
          });
      });
    }
  }

  function bindCard(card) {
    var id = parseInt(card.getAttribute('data-id'), 10);
    if (!id) return;

    card.querySelector('[data-action="view-photo"]')?.addEventListener('click', function (e) {
      e.preventDefault();
      openPhotoViewer(card);
    });

    card.querySelector('[data-action="like"]')?.addEventListener('click', function () {
      if (!window.userIsLoggedIn) { requireLogin(); return; }
      var fd = csrfFd();
      fd.append('id_publicacion', String(id));
      postJson(API_LIKE, fd)
        .then(function (res) {
          var d = res.data;
          if (!d.ok) {
            handleActionError(d, 'No se pudo actualizar Me gusta');
            return;
          }
          syncCardLikeUi(card, d.liked, d.likes);
          if (photoViewerState.id === id) {
            syncViewerLikeUi(
              d.liked,
              d.likes,
              parseInt(card.dataset.comentarios || '0', 10),
              parseInt(card.dataset.compartidos || '0', 10)
            );
          }
        })
        .catch(function () {
          alert('No se pudo actualizar Me gusta');
        });
    });

    card.querySelector('[data-action="comment"]')?.addEventListener('click', function () {
      var panel = card.querySelector('.pub-feed__comments');
      if (!panel) return;
      var open = panel.hasAttribute('hidden');
      if (open) {
        panel.removeAttribute('hidden');
        loadComments(card, id);
      } else {
        panel.setAttribute('hidden', '');
      }
    });

    card.querySelector('[data-action="share"]')?.addEventListener('click', function () {
      if (!window.userIsLoggedIn) { requireLogin(); return; }
      var fd = csrfFd();
      fd.append('id_publicacion', String(id));
      postJson(API_SHARE, fd)
        .then(function (res) {
          var d = res.data;
          if (!d.ok) {
            handleActionError(d, 'No se pudo compartir');
            return;
          }
          card.dataset.compartidos = String(d.compartidos);
          updateStats(card, {
            likes: parseInt(card.dataset.likes || '0', 10),
            comentarios: parseInt(card.dataset.comentarios || '0', 10),
            compartidos: d.compartidos,
          });
          if (photoViewerState.id === id) {
            syncViewerStats(document.getElementById('pub-photo-viewer'), {
              likes: parseInt(card.dataset.likes || '0', 10),
              comentarios: parseInt(card.dataset.comentarios || '0', 10),
              compartidos: d.compartidos,
            });
          }
          var url = d.share_url || (window.location.origin + '/?pub=' + id + '#pub-' + id);
          return sharePublicationUrl(url);
        })
        .catch(function () {
          alert('No se pudo compartir');
        });
    });

    card.querySelector('.pub-feed__comment-form')?.addEventListener('submit', function (e) {
      e.preventDefault();
      if (!window.userIsLoggedIn) { requireLogin(); return; }
      var input = e.target.querySelector('input');
      var text = (input && input.value || '').trim();
      if (!text) return;
      var fd = csrfFd();
      fd.append('id_publicacion', String(id));
      fd.append('comentario', text);
      fetch(API_COM_SAVE, { method: 'POST', body: fd, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (d) {
          if (!d.ok) {
            alert(d.error || 'No se pudo comentar');
            if (d.error && d.error.indexOf('sesión') >= 0) requireLogin();
            return;
          }
          if (input) input.value = '';
          card.dataset.comentarios = String(d.comentarios);
          loadComments(card, id);
          updateStats(card, {
            likes: parseInt(card.dataset.likes || '0', 10),
            comentarios: d.comentarios,
            compartidos: parseInt(card.dataset.compartidos || '0', 10),
          });
          var viewer = document.getElementById('pub-photo-viewer');
          if (viewer && !viewer.hidden && photoViewerState.id === id) {
            loadViewerComments(viewer, id);
            syncViewerStats(viewer, {
              likes: parseInt(card.dataset.likes || '0', 10),
              comentarios: d.comentarios,
              compartidos: parseInt(card.dataset.compartidos || '0', 10),
            });
          }
        });
    });
  }

  var PER_PAGE_OPTIONS = (window.AdminPagination && window.AdminPagination.DEFAULT_ALLOWED)
    ? window.AdminPagination.DEFAULT_ALLOWED.slice()
    : [15, 25, 50, 100];

  var feedState = {
    root: null,
    page: 1,
    perPage: PER_PAGE_OPTIONS[0] || 15,
    totalPages: 1,
    totalItems: 0,
    loading: false,
    observer: null,
    infinite: false,
  };

  function setFeedStatus(text, show) {
    var status = document.getElementById('pub-feed-more-status');
    if (!status) return;
    if (!show || !text) {
      status.hidden = true;
      status.textContent = '';
      return;
    }
    status.hidden = false;
    status.textContent = text;
  }

  function scrollPubFeedToTop() {
    var scrollRoot = getFeedScrollRoot();
    if (scrollRoot) {
      scrollRoot.scrollTo({ top: 0, behavior: 'smooth' });
    }
  }

  function renderFeedPagination(data) {
    if (feedState.infinite) return;
    var pagEl = document.getElementById('pagination-container');
    if (!pagEl) return;

    var meta = (data && data.pagination) ? data.pagination : {
      page: feedState.page,
      per_page: feedState.perPage,
      total_pages: feedState.totalPages,
      total_items: feedState.totalItems,
    };

    if (!data || !(Number(meta.total_items) > 0) || typeof window.AdminPagination === 'undefined') {
      pagEl.innerHTML = '';
      return;
    }

    if (typeof window.AdminPagination.renderFromResponse === 'function') {
      var rendered = window.AdminPagination.renderFromResponse(pagEl, meta, {
        fallbackPerPage: feedState.perPage,
        onPageChange: function (p) {
          fetchFeedPage(p, true).then(scrollPubFeedToTop);
        },
        onPerPageChange: function (n) {
          feedState.perPage = n;
          fetchFeedPage(1, true).then(scrollPubFeedToTop);
        },
      });
      if (rendered) {
        feedState.page = rendered.currentPage;
        feedState.perPage = rendered.perPage;
        feedState.totalPages = rendered.totalPages;
        feedState.totalItems = rendered.totalItems;
      }
      return;
    }

    window.AdminPagination.render(pagEl, {
      currentPage: Number(meta.page || feedState.page),
      totalPages: Number(meta.total_pages || 1),
      totalItems: Number(meta.total_items || 0),
      perPage: Number(meta.per_page || feedState.perPage),
      allowedPerPage: PER_PAGE_OPTIONS,
      onPageChange: function (p) {
        fetchFeedPage(p, true).then(scrollPubFeedToTop);
      },
      onPerPageChange: function (n) {
        feedState.perPage = n;
        fetchFeedPage(1, true).then(scrollPubFeedToTop);
      },
    });
  }

  function ensureFeedImages(root) {
    if (!root) return;
    var imgs = root.querySelectorAll('.pub-feed__media img');
    Array.prototype.forEach.call(imgs, function (img) {
      img.setAttribute('loading', 'eager');
      img.style.display = 'block';
      img.style.width = '100%';
      img.style.height = 'auto';
      img.style.maxWidth = '100%';
      img.style.visibility = 'visible';
      img.style.opacity = '1';
      // Re-disparar carga si el navegador dejó el recurso “lazy” sin fetch
      if (!img.complete || img.naturalWidth === 0) {
        var src = img.getAttribute('src') || '';
        if (src) {
          img.removeAttribute('src');
          img.setAttribute('src', src);
        }
      }
    });
  }

  function mountFeedItems(root, items, replace) {
    if (!root) return;
    if (replace) root.innerHTML = '';
    if (!items || !items.length) {
      if (replace) root.innerHTML = '<p class="pub-feed__empty">Aún no hay publicaciones.</p>';
      return;
    }
    var wrap = document.createElement('div');
    wrap.innerHTML = items.map(renderPost).join('');
    Array.prototype.slice.call(wrap.children).forEach(function (card) {
      var id = card.getAttribute('data-id');
      var item = items.find(function (p) { return String(p.id_publicacion) === String(id); });
      if (item) {
        card.dataset.likes = String(item.likes || 0);
        card.dataset.comentarios = String(item.comentarios || 0);
        card.dataset.compartidos = String(item.compartidos || 0);
      }
      root.appendChild(card);
      bindCard(card);
      initContentToggle(card);
    });
    ensureFeedImages(root);
  }

  function getFeedScrollRoot() {
    // Red Social móvil: scroll de página (viewport), no columna
    if (
      document.body.classList.contains('page-red-social') &&
      window.matchMedia &&
      window.matchMedia('(max-width: 991px)').matches
    ) {
      return null;
    }
    return document.querySelector('.home-portada-block__body--pub')
      || document.querySelector('.home-portada-grid__col--pub')
      || null;
  }

  function disconnectFeedObserver() {
    if (feedState.observer) {
      feedState.observer.disconnect();
      feedState.observer = null;
    }
  }

  function setupInfiniteScroll() {
    disconnectFeedObserver();
    if (!feedState.infinite) return;
    var sentinel = document.getElementById('pub-feed-sentinel');
    if (!sentinel || typeof IntersectionObserver === 'undefined') return;

    feedState.observer = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) loadMoreFeed();
      });
    }, {
      root: getFeedScrollRoot(),
      rootMargin: '240px 0px',
      threshold: 0,
    });
    feedState.observer.observe(sentinel);
  }

  function loadMoreFeed() {
    if (!feedState.infinite || feedState.loading) return;
    if (feedState.page >= feedState.totalPages) {
      setFeedStatus(feedState.page > 1 ? 'No hay más publicaciones.' : '', feedState.page > 1);
      return;
    }
    return fetchFeedPage(feedState.page + 1, false);
  }

  function fetchFeedPage(page, replace) {
    var root = feedState.root || document.getElementById('pub-feed-root');
    if (!root) return Promise.resolve();
    feedState.root = root;
    feedState.loading = true;
    if (replace) {
      setFeedStatus('', false);
      root.innerHTML = '<p class="pub-feed__loading">Cargando publicaciones…</p>';
    } else {
      setFeedStatus('Cargando más publicaciones…', true);
    }

    return fetch(API_LIST + '?per_page=' + encodeURIComponent(feedState.perPage) + '&page=' + encodeURIComponent(page))
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (!d.ok) {
          if (replace) root.innerHTML = '<p class="pub-feed__empty">No se pudieron cargar las publicaciones.</p>';
          setFeedStatus(d.error || 'No se pudieron cargar más publicaciones.', true);
          renderFeedPagination(null);
          return;
        }

        feedState.page = parseInt(d.page || page, 10) || page;
        feedState.perPage = parseInt(d.per_page || feedState.perPage, 10) || feedState.perPage;
        feedState.totalPages = Math.max(1, parseInt(d.total_pages || 1, 10));
        feedState.totalItems = Math.max(0, parseInt(d.total_items || d.total || 0, 10));
        var items = d.items || [];

        if (replace && !items.length) {
          root.innerHTML = '<p class="pub-feed__empty">Aún no hay publicaciones.</p>';
          setFeedStatus('', false);
          renderFeedPagination(d);
          return;
        }

        if (replace) root.innerHTML = '';
        mountFeedItems(root, items, false);

        if (feedState.infinite) {
          if (feedState.page >= feedState.totalPages) {
            setFeedStatus(feedState.page > 1 ? 'No hay más publicaciones.' : '', feedState.page > 1);
          } else {
            setFeedStatus('', false);
          }
        } else {
          setFeedStatus('', false);
          renderFeedPagination(d);
        }

        if (replace) {
          var hash = window.location.hash;
          if (hash && hash.indexOf('pub-') === 1) {
            var el = document.querySelector(hash);
            if (el) el.scrollIntoView({ behavior: 'smooth', block: 'center' });
          }
        }
      })
      .catch(function () {
        if (replace) root.innerHTML = '<p class="pub-feed__empty">No se pudieron cargar las publicaciones.</p>';
        setFeedStatus('No se pudieron cargar más publicaciones.', true);
        renderFeedPagination(null);
      })
      .finally(function () {
        feedState.loading = false;
      });
  }

  function loadFeed(rootEl, opts) {
    var options = opts || {};
    var root = rootEl || document.getElementById('pub-feed-root');
    if (!root) return Promise.resolve();

    feedState.root = root;
    feedState.page = 1;
    var perFromAttr = parseInt(options.perPage || root.getAttribute('data-per-page') || String(PER_PAGE_OPTIONS[0] || 15), 10) || 15;
    feedState.perPage = PER_PAGE_OPTIONS.indexOf(perFromAttr) !== -1
      ? perFromAttr
      : (PER_PAGE_OPTIONS[0] || 15);
    feedState.totalPages = 1;
    feedState.totalItems = 0;
    feedState.infinite = options.infinite != null
      ? !!options.infinite
      : (root.getAttribute('data-infinite') === '1' || !!document.getElementById('pub-feed-sentinel'));

    if (!feedState.infinite) {
      disconnectFeedObserver();
      var pagEl = document.getElementById('pagination-container');
      if (pagEl) pagEl.innerHTML = '';
    } else {
      setupInfiniteScroll();
    }
    return fetchFeedPage(1, true);
  }

  document.addEventListener('DOMContentLoaded', function () {
    initMoreMenus();
    var root = document.getElementById('pub-feed-root');
    if (!root) return;
    // Portada inicio en móvil: el grid está oculto; no cargar ahí.
    if (
      document.body.classList.contains('page-inicio') &&
      root.closest('.home-section--portada-grid') &&
      window.matchMedia &&
      window.matchMedia('(max-width: 1024px)').matches
    ) {
      return;
    }

    var opts = {};
    if (document.body.classList.contains('page-red-social')) {
      opts.infinite = true;
      root.setAttribute('data-infinite', '1');
      var pagEl = document.getElementById('pagination-container');
      if (pagEl) {
        pagEl.hidden = true;
        pagEl.style.display = 'none';
      }
    }

    loadFeed(root, opts);
  });

  window.PubFeed = {
    renderPost: renderPost,
    bindCard: bindCard,
    initContentToggle: initContentToggle,
    refreshContentToggles: refreshContentToggles,
    loadFeed: loadFeed,
    loadMoreFeed: loadMoreFeed,
    openPhotoViewer: openPhotoViewer,
    closePhotoViewer: closePhotoViewer,
    initMoreMenus: initMoreMenus,
  };
})();
