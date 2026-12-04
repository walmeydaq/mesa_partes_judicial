(function () {
  'use strict';

  if (window.__noticiaLightboxInit) return;
  window.__noticiaLightboxInit = true;

  var lightboxZoom = {
    scale: 1,
    min: 1,
    max: 3,
    step: 0.5,
    x: 0,
    y: 0,
    dragging: false,
    startX: 0,
    startY: 0,
    originX: 0,
    originY: 0,
  };

  function lightboxStage(modal) {
    return modal ? modal.querySelector('.noticias-lightbox__stage') : null;
  }

  function lightboxImg(modal) {
    return modal ? modal.querySelector('.noticias-lightbox__img') : null;
  }

  function ensureLightboxStyles() {
    if (document.getElementById('noticia-lightbox-styles')) return;
    var probe = document.createElement('div');
    probe.className = 'noticias-lightbox';
    probe.hidden = true;
    document.body.appendChild(probe);
    var fixed = window.getComputedStyle(probe).position === 'fixed';
    probe.remove();
    if (fixed) return;
    var style = document.createElement('style');
    style.id = 'noticia-lightbox-styles';
    style.textContent =
      'body.noticias-lightbox-open{overflow:hidden}' +
      '.noticias-lightbox{position:fixed;inset:0;z-index:40000;display:flex;align-items:center;justify-content:center;padding:16px;box-sizing:border-box}' +
      '.noticias-lightbox[hidden]{display:none!important}' +
      '.noticias-lightbox__backdrop{position:absolute;inset:0;background:rgba(15,15,15,.82);cursor:pointer}' +
      '.noticias-lightbox__box{position:relative;z-index:1;width:90vw;height:90vh;max-width:calc(100vw - 32px);max-height:calc(100vh - 32px);background:#111;border-radius:12px;overflow:hidden;display:flex;align-items:center;justify-content:center}' +
      '.noticias-lightbox__stage{width:100%;height:100%;overflow:hidden;cursor:zoom-in;touch-action:none}' +
      '.noticias-lightbox__stage.is-zoomed{cursor:grab}' +
      '.noticias-lightbox__img{width:100%;height:100%;max-width:90vw;max-height:90vh;object-fit:contain;display:block;transform-origin:center center;user-select:none;-webkit-user-drag:none;pointer-events:none}' +
      '.noticias-lightbox__close,.noticias-lightbox__zoom{position:absolute;z-index:2;width:40px;height:40px;border:0;border-radius:50%;background:rgba(255,255,255,.95);color:#1a1a1a;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;box-shadow:0 2px 10px rgba(0,0,0,.2)}' +
      '.noticias-lightbox__close{top:10px;right:10px;font-size:1.25rem}' +
      '.noticias-lightbox__zoom{top:10px;right:58px}';
    document.head.appendChild(style);
  }

  function applyLightboxZoom(modal) {
    var stage = lightboxStage(modal);
    var img = lightboxImg(modal);
    var zoomBtn = modal ? modal.querySelector('.noticias-lightbox__zoom') : null;
    if (!stage || !img) return;
    var zoomed = lightboxZoom.scale > 1.01;
    if (!zoomed) {
      lightboxZoom.x = 0;
      lightboxZoom.y = 0;
    }
    img.style.transform = 'translate(' + lightboxZoom.x + 'px,' + lightboxZoom.y + 'px) scale(' + lightboxZoom.scale + ')';
    stage.classList.toggle('is-zoomed', zoomed);
    stage.classList.toggle('is-dragging', lightboxZoom.dragging);
    if (zoomBtn) {
      zoomBtn.setAttribute('aria-pressed', zoomed ? 'true' : 'false');
      zoomBtn.setAttribute('aria-label', zoomed ? 'Alejar imagen' : 'Acercar imagen');
      var icon = zoomBtn.querySelector('i');
      if (icon) icon.className = zoomed ? 'fa-solid fa-magnifying-glass-minus' : 'fa-solid fa-magnifying-glass-plus';
    }
  }

  function resetLightboxZoom(modal) {
    lightboxZoom.scale = 1;
    lightboxZoom.x = 0;
    lightboxZoom.y = 0;
    lightboxZoom.dragging = false;
    applyLightboxZoom(modal);
  }

  function toggleLightboxZoom(modal) {
    if (lightboxZoom.scale > 1.01) {
      resetLightboxZoom(modal);
      return;
    }
    lightboxZoom.scale = Math.min(lightboxZoom.max, 2);
    applyLightboxZoom(modal);
  }

  function bindLightboxZoom(modal) {
    if (!modal || modal.dataset.zoomBound === '1') return;
    modal.dataset.zoomBound = '1';
    var stage = lightboxStage(modal);
    var zoomBtn = modal.querySelector('.noticias-lightbox__zoom');
    if (!stage) return;
    if (zoomBtn) {
      zoomBtn.addEventListener('click', function (e) {
        e.preventDefault();
        e.stopPropagation();
        toggleLightboxZoom(modal);
      });
    }
    stage.addEventListener('click', function (e) {
      if (e.target.closest('[data-noticia-lightbox-close], .noticias-lightbox__zoom')) return;
      if (lightboxZoom.dragging) return;
      toggleLightboxZoom(modal);
    });
    stage.addEventListener('wheel', function (e) {
      if (modal.hidden) return;
      e.preventDefault();
      var next = lightboxZoom.scale + (e.deltaY < 0 ? lightboxZoom.step : -lightboxZoom.step);
      lightboxZoom.scale = Math.max(lightboxZoom.min, Math.min(lightboxZoom.max, next));
      applyLightboxZoom(modal);
    }, { passive: false });
    stage.addEventListener('pointerdown', function (e) {
      if (lightboxZoom.scale <= 1.01) return;
      if (e.target.closest('[data-noticia-lightbox-close], .noticias-lightbox__zoom')) return;
      lightboxZoom.dragging = true;
      lightboxZoom.startX = e.clientX;
      lightboxZoom.startY = e.clientY;
      lightboxZoom.originX = lightboxZoom.x;
      lightboxZoom.originY = lightboxZoom.y;
      try { stage.setPointerCapture(e.pointerId); } catch (err) { /* noop */ }
      applyLightboxZoom(modal);
    });
    stage.addEventListener('pointermove', function (e) {
      if (!lightboxZoom.dragging) return;
      lightboxZoom.x = lightboxZoom.originX + (e.clientX - lightboxZoom.startX);
      lightboxZoom.y = lightboxZoom.originY + (e.clientY - lightboxZoom.startY);
      applyLightboxZoom(modal);
    });
    function endDrag(e) {
      if (!lightboxZoom.dragging) return;
      lightboxZoom.dragging = false;
      try { stage.releasePointerCapture(e.pointerId); } catch (err) { /* noop */ }
      applyLightboxZoom(modal);
    }
    stage.addEventListener('pointerup', endDrag);
    stage.addEventListener('pointercancel', endDrag);
  }

  function closeNoticiaLightbox() {
    var modal = document.getElementById('noticia-lightbox');
    if (!modal || modal.hidden) return;
    modal.hidden = true;
    document.body.classList.remove('noticias-lightbox-open');
    resetLightboxZoom(modal);
    var img = lightboxImg(modal);
    if (img) {
      img.removeAttribute('src');
      img.alt = '';
    }
  }

  function ensureNoticiaLightbox() {
    ensureLightboxStyles();
    var modal = document.getElementById('noticia-lightbox');
    if (modal) return modal;
    modal = document.createElement('div');
    modal.id = 'noticia-lightbox';
    modal.className = 'noticias-lightbox';
    modal.setAttribute('role', 'dialog');
    modal.setAttribute('aria-modal', 'true');
    modal.setAttribute('aria-label', 'Imagen ampliada');
    modal.hidden = true;
    modal.innerHTML =
      '<div class="noticias-lightbox__backdrop" data-noticia-lightbox-close aria-hidden="true"></div>' +
      '<div class="noticias-lightbox__box">' +
        '<button type="button" class="noticias-lightbox__zoom" aria-label="Acercar imagen" aria-pressed="false">' +
          '<i class="fa-solid fa-magnifying-glass-plus" aria-hidden="true"></i>' +
        '</button>' +
        '<button type="button" class="noticias-lightbox__close" data-noticia-lightbox-close aria-label="Cerrar">' +
          '<i class="fa-solid fa-xmark" aria-hidden="true"></i>' +
        '</button>' +
        '<div class="noticias-lightbox__stage">' +
          '<img class="noticias-lightbox__img" src="" alt="">' +
        '</div>' +
      '</div>';
    document.body.appendChild(modal);
    modal.querySelectorAll('[data-noticia-lightbox-close]').forEach(function (el) {
      el.addEventListener('click', function (e) {
        e.preventDefault();
        e.stopPropagation();
        closeNoticiaLightbox();
      });
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') closeNoticiaLightbox();
    });
    bindLightboxZoom(modal);
    return modal;
  }

  function openNoticiaLightbox(src, alt) {
    var modal = ensureNoticiaLightbox();
    var img = lightboxImg(modal);
    if (!img || !src) return;
    img.src = src;
    img.alt = alt || 'Imagen de la noticia';
    resetLightboxZoom(modal);
    modal.hidden = false;
    document.body.classList.add('noticias-lightbox-open');
    var closeBtn = modal.querySelector('.noticias-lightbox__close');
    if (closeBtn) closeBtn.focus();
  }

  document.addEventListener('click', function (e) {
    if (e.target.closest('#noticia-lightbox')) return;
    var mediaImg = e.target.closest('.noticias-detail__media img');
    var mediaBtn = e.target.closest('[data-noticia-lightbox]');
    if (!mediaImg && !mediaBtn) return;
    var img = mediaImg || mediaBtn.querySelector('img');
    if (!img) return;
    var src = img.currentSrc || img.getAttribute('src') || '';
    if (!src) return;
    e.preventDefault();
    openNoticiaLightbox(src, img.getAttribute('alt') || '');
  });
})();

(function () {
  'use strict';

  var root = document.getElementById('noticia-detail');
  if (!root) return;

  var id = parseInt(root.getAttribute('data-id') || '0', 10);
  if (!id) return;

  var API_LIKE = '/models/directorio_publicacion_like.php';
  var API_COM_LIST = '/models/directorio_publicacion_comentario_listar.php';
  var API_COM_SAVE = '/models/directorio_publicacion_comentario_guardar.php';
  var API_SHARE = '/models/directorio_publicacion_compartir.php';
  var API_REPORT = '/models/directorio_publicacion_reportar.php';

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

  function csrfFd() {
    var fd = new FormData();
    fd.append('csrf_token', window.CSRF_TOKEN || '');
    return fd;
  }

  function formatVisitasLabel(n) {
    n = parseInt(n, 10) || 0;
    return n + ' visita' + (n === 1 ? '' : 's');
  }

  function storageKey(pubId) {
    return 'noticia_visita_' + pubId;
  }

  function registradaReciente(pubId) {
    try {
      var raw = sessionStorage.getItem(storageKey(pubId));
      if (!raw) return false;
      var ts = parseInt(raw, 10);
      return Number.isFinite(ts) && Date.now() - ts < 5 * 60 * 1000;
    } catch (e) {
      return false;
    }
  }

  function marcarRegistrada(pubId) {
    try {
      sessionStorage.setItem(storageKey(pubId), String(Date.now()));
    } catch (e) { /* ignore */ }
  }

  function actualizarContador(visitas) {
    var el = document.getElementById('noticia-detail-views');
    if (el) el.textContent = formatVisitasLabel(visitas);
  }

  function updateStats() {
    var likes = parseInt(root.dataset.likes || '0', 10);
    var comentarios = parseInt(root.dataset.comentarios || '0', 10);
    var likesEl = root.querySelector('[data-stat="likes"]');
    var comEl = root.querySelector('[data-stat="comentarios"]');
    if (likesEl) likesEl.textContent = likes > 0 ? likes + ' Me gusta' : '';
    if (comEl) comEl.textContent = comentarios > 0 ? comentarios + ' comentarios' : '';
  }

  function syncLikeUi(liked, likes) {
    root.dataset.likes = String(likes);
    var btn = root.querySelector('[data-action="like"]');
    if (btn) {
      btn.classList.toggle('is-liked', !!liked);
      btn.setAttribute('aria-pressed', liked ? 'true' : 'false');
      var icon = btn.querySelector('i');
      if (icon) icon.className = (liked ? 'fa-solid' : 'fa-regular') + ' fa-thumbs-up';
    }
    updateStats();
  }

  function loadComments() {
    var list = root.querySelector('.noticias-card__comments-list');
    if (!list) return;
    fetch(API_COM_LIST + '?id_publicacion=' + encodeURIComponent(id), { credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (!d.ok) return;
        var items = d.items || [];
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

  function toAbsolute(url) {
    if (!url) return window.location.href;
    if (url.indexOf('http') === 0) return url;
    return window.location.origin + (url.charAt(0) === '/' ? url : '/' + url);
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

  function openReportModal() {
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

  function closeMoreMenu() {
    var wrap = root.querySelector('.noticias-card__more');
    if (!wrap) return;
    wrap.classList.remove('is-open');
    var menu = wrap.querySelector('.noticias-card__more-menu');
    var btn = wrap.querySelector('.noticias-card__more-btn');
    if (menu) menu.hidden = true;
    if (btn) btn.setAttribute('aria-expanded', 'false');
  }

  root.querySelector('[data-action="like"]')?.addEventListener('click', function () {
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
        syncLikeUi(d.liked, d.likes);
      })
      .catch(function () { alert('No se pudo actualizar Me gusta'); });
  });

  root.querySelector('[data-action="comment"]')?.addEventListener('click', function () {
    var panel = document.getElementById('noticia-comments');
    if (!panel) return;
    var open = panel.hasAttribute('hidden');
    if (open) {
      panel.removeAttribute('hidden');
      loadComments();
    } else {
      panel.setAttribute('hidden', '');
    }
  });

  root.querySelector('[data-action="share"]')?.addEventListener('click', function () {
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
        root.dataset.compartidos = String(d.compartidos || 0);
        var url = toAbsolute(d.share_url || root.dataset.shareUrl || window.location.href);
        return shareUrl(url);
      })
      .catch(function () { alert('No se pudo compartir'); });
  });

  root.querySelector('[data-action="more"]')?.addEventListener('click', function (e) {
    e.preventDefault();
    e.stopPropagation();
    var wrap = root.querySelector('.noticias-card__more');
    if (!wrap) return;
    var willOpen = !wrap.classList.contains('is-open');
    closeMoreMenu();
    if (willOpen) {
      wrap.classList.add('is-open');
      var menu = wrap.querySelector('.noticias-card__more-menu');
      var btn = wrap.querySelector('.noticias-card__more-btn');
      if (menu) menu.hidden = false;
      if (btn) btn.setAttribute('aria-expanded', 'true');
    }
  });

  root.querySelector('[data-action="report"]')?.addEventListener('click', function (e) {
    e.preventDefault();
    e.stopPropagation();
    closeMoreMenu();
    openReportModal();
  });

  root.querySelector('.noticias-card__comment-form')?.addEventListener('submit', function (e) {
    e.preventDefault();
    if (!window.userIsLoggedIn) { requireLogin(); return; }
    var input = root.querySelector('.noticias-card__comment-form input');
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
        root.dataset.comentarios = String(d.comentarios || 0);
        updateStats();
        loadComments();
      })
      .catch(function () { alert('No se pudo comentar'); });
  });

  document.addEventListener('click', function (e) {
    if (!e.target.closest('.noticias-card__more')) {
      closeMoreMenu();
    }
  });

  if (!registradaReciente(id)) {
    var vFd = csrfFd();
    vFd.append('id_publicacion', String(id));
    fetch('/models/noticia_visita_registrar.php', {
      method: 'POST',
      body: vFd,
      credentials: 'same-origin',
    })
      .then(function (r) { return r.json(); })
      .then(function (json) {
        if (!json || !json.ok || typeof json.visitas === 'undefined') return;
        marcarRegistrada(id);
        actualizarContador(json.visitas);
      })
      .catch(function () { /* ignore */ });
  }
})();
