(function () {
  'use strict';

  var VISITA_GUIA_INTERVALO_MS = 5 * 60 * 1000;

  function formatVisitasLabel(count) {
    var n = Number(count) || 0;
    return n + ' visita' + (n === 1 ? '' : 's');
  }

  function formatVisitasHeroLabel(count) {
    var n = Number(count) || 0;
    return 'Visitado : ' + n + (n === 1 ? ' vez' : ' veces');
  }

  function visitaGuiaStorageKey(idPunto) {
    return 'guia_punto_visita_' + idPunto;
  }

  function visitaGuiaRegistradaReciente(idPunto) {
    try {
      var raw = sessionStorage.getItem(visitaGuiaStorageKey(idPunto));
      if (!raw) return false;
      var ts = Number(raw);
      return Number.isFinite(ts) && Date.now() - ts < VISITA_GUIA_INTERVALO_MS;
    } catch (e) {
      return false;
    }
  }

  function visitaGuiaMarcarRegistrada(idPunto) {
    try {
      sessionStorage.setItem(visitaGuiaStorageKey(idPunto), String(Date.now()));
    } catch (e) {
      /* ignore */
    }
  }

  function actualizarContadorVisitasGuia(idPunto, visitas) {
    document.querySelectorAll('[data-guia-visits="' + idPunto + '"] .dir-card__visits-count').forEach(function (el) {
      el.textContent = formatVisitasLabel(visitas);
    });
    var detailEl = document.getElementById('guia-detail-views');
    if (detailEl) {
      detailEl.innerHTML = '<i class="fa-regular fa-eye" aria-hidden="true"></i> ' + formatVisitasHeroLabel(visitas);
    }
  }

  function registrarVisitaGuia(idPunto) {
    var id = parseInt(String(idPunto), 10);
    if (!id || visitaGuiaRegistradaReciente(id)) return Promise.resolve();

    var fd = new FormData();
    fd.append('id_punto', String(id));
    fd.append('csrf_token', window.CSRF_TOKEN || '');

    return fetch('/models/guia_visita_registrar.php', {
      method: 'POST',
      body: fd,
      credentials: 'same-origin',
    })
      .then(function (r) { return r.json(); })
      .then(function (json) {
        if (!json.ok || typeof json.visitas === 'undefined') return;
        visitaGuiaMarcarRegistrada(id);
        actualizarContadorVisitasGuia(id, json.visitas);
      })
      .catch(function () { /* silencioso */ });
  }

  function guiaYoutubeEmbedWithAutoplay(url, forceAutoplay) {
    if (!url) return '';
    if (forceAutoplay === false) return url;
    if (/[?&]autoplay=1(?:&|$)/.test(url)) return url;
    return url + (url.indexOf('?') >= 0 ? '&' : '?') + 'autoplay=1';
  }

  function setGuiaYoutubeIframeSrc(iframe, embedUrl, autoplay) {
    if (!iframe || !embedUrl) return;
    var shouldAutoplay = autoplay !== false && iframe.getAttribute('data-autoplay') === '1';
    iframe.setAttribute('src', guiaYoutubeEmbedWithAutoplay(embedUrl, shouldAutoplay));
  }

  /**
   * Carga/re-carga los iframes de YouTube de la pestaña «Galería de videos».
   *
   * - autoplayEnabled=false: carga sin activar autoplay.
   * - autoplayEnabled=true: fuerza recarga para que el iframe incluya autoplay (si tiene data-autoplay="1").
   */
  function loadGuiaVideoIframe(autoplayEnabled) {
    var autoplay = autoplayEnabled === true;
    document
      .querySelectorAll('#guia-panel-video .guia-youtube-embed')
      .forEach(function (iframe) {
        var src = iframe.getAttribute('data-src') || '';
        if (!src) return;

        if (!iframe.getAttribute('src')) {
          setGuiaYoutubeIframeSrc(iframe, src, autoplay);
          return;
        }

        if (autoplay) {
          setGuiaYoutubeIframeSrc(iframe, src, true);
        }
      });
  }

  /** Detiene la reproducción al salir de la pestaña «Galería de videos». */
  function stopGuiaVideoIframe() {
    document.querySelectorAll('#guia-panel-video .guia-youtube-embed').forEach(function (iframe) {
      if (!iframe.getAttribute('src')) return;
      iframe.removeAttribute('src');
    });
  }

  function loadGuia360Iframes() {
    var allows = true;
    try {
      if (window.ChinchaConsent && typeof window.ChinchaConsent.allowsTerceros === 'function') {
        allows = window.ChinchaConsent.allowsTerceros();
      } else if (document.documentElement.getAttribute('data-chincha-consent') === 'necessary') {
        allows = false;
      }
    } catch (e) {
      allows = true;
    }
    if (!allows) return;

    document.querySelectorAll('.guia-360-embed[data-src]').forEach(function (iframe) {
      var src = iframe.getAttribute('data-src') || '';
      if (!src || iframe.getAttribute('src')) return;
      iframe.setAttribute('src', src);
    });
  }

  function initGuiaYtGallery() {
    document.querySelectorAll('[data-guia-yt-gallery]').forEach(function (gallery) {
      if (gallery.dataset.galleryBound === '1') return;
      gallery.dataset.galleryBound = '1';

      var iframe = gallery.querySelector('.guia-yt-gallery__player .guia-youtube-embed');
      var cards = gallery.querySelectorAll('.guia-yt-card');
      if (!iframe || !cards.length) return;

      cards.forEach(function (card) {
        card.addEventListener('click', function () {
          var embed = card.getAttribute('data-embed') || '';
          if (!embed) return;

          cards.forEach(function (item) {
            item.classList.remove('is-active');
            item.setAttribute('aria-pressed', 'false');
          });
          card.classList.add('is-active');
          card.setAttribute('aria-pressed', 'true');
          iframe.setAttribute('data-src', embed);
          var allowAutoplay = gallery.closest('#guia-panel-video') !== null;
          setGuiaYoutubeIframeSrc(iframe, embed, allowAutoplay);
        });
      });
    });
  }

  function scrollToGuiaPanel(tabId) {
    var panel = document.getElementById('guia-panel-' + tabId);
    if (!panel) return;
    var top = panel.getBoundingClientRect().top + window.scrollY - 100;
    window.scrollTo({ top: top, behavior: 'smooth' });
  }

  function activateGuiaTab(tabId) {
    var root = document.getElementById('guia-lugar-root');
    if (!root) return;

    root.querySelectorAll('.afiliado-tabs__btn[data-tab]').forEach(function (btn) {
      var active = btn.getAttribute('data-tab') === tabId;
      btn.classList.toggle('is-active', active);
      btn.setAttribute('aria-selected', active ? 'true' : 'false');
    });

    root.querySelectorAll('.afiliado-tabs__panel').forEach(function (panel) {
      var isTarget = panel.id === 'guia-panel-' + tabId;
      panel.classList.toggle('is-active', isTarget);
      if (isTarget) {
        panel.removeAttribute('hidden');
      } else {
        panel.setAttribute('hidden', '');
      }
    });

    if (tabId === 'ubicacion' || tabId === 'inicio') {
      initMap();
    }

    if (tabId === 'video') {
      loadGuiaVideoIframe(true);
      initGuiaYtGallery();
    } else {
      stopGuiaVideoIframe();
    }

    if (tabId === 'vista360' || tabId === 'inicio') {
      loadGuia360Iframes();
    }
  }

  function initTabs() {
    var root = document.getElementById('guia-lugar-root');
    if (!root) return;

    root.querySelectorAll('.afiliado-tabs__btn[data-tab]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        activateGuiaTab(btn.getAttribute('data-tab') || 'inicio');
      });
    });

    root.querySelectorAll('[data-goto-tab]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var tabId = btn.getAttribute('data-goto-tab') || 'inicio';
        activateGuiaTab(tabId);
        scrollToGuiaPanel(tabId);
      });
    });

    if (window.location.hash === '#guia-lugar-mapa' || window.location.hash === '#ubicacion') {
      activateGuiaTab('ubicacion');
    }
  }

  function bindGuiaQrButtons() {
    document.querySelectorAll('[data-guia-qr]').forEach(function (btn) {
      if (btn.dataset.boundQr) return;
      btn.dataset.boundQr = '1';
      btn.addEventListener('click', function () {
        if (typeof window.openAfiliadoQr !== 'function') return;
        var slug = btn.getAttribute('data-slug') || '';
        var nombre = btn.getAttribute('data-nombre') || '';
        var url = btn.getAttribute('data-url') || '';
        if (!url && slug) {
          url = '/guia_turistica/' + String(slug).replace(/^\/+|\/+$/g, '');
        }
        window.openAfiliadoQr({
          slug: slug,
          nombre: nombre,
          url: url,
          fileBase: 'guia-' + String(slug || 'punto').replace(/[^\w.-]+/g, '-'),
          lead: 'Escanea este código para abrir el punto turístico',
          shareLabel: 'Mira este punto en la guía: ',
        });
      });
    });
  }

  function initCoverActions() {
    bindGuiaQrButtons();
    document.querySelectorAll('[data-guia-action]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var action = btn.getAttribute('data-guia-action');
        if (action === 'map') {
          activateGuiaTab('ubicacion');
          var panel = document.getElementById('guia-panel-ubicacion');
          if (panel) {
            var top = panel.getBoundingClientRect().top + window.scrollY - 100;
            window.scrollTo({ top: top, behavior: 'smooth' });
          }
          return;
        }
        if (action === 'gallery') {
          activateGuiaTab('galeria');
          var galPanel = document.getElementById('guia-panel-galeria');
          if (galPanel) {
            var galTop = galPanel.getBoundingClientRect().top + window.scrollY - 100;
            window.scrollTo({ top: galTop, behavior: 'smooth' });
          }
          return;
        }
        if (action === 'video') {
          activateGuiaTab('video');
          var videoPanel = document.getElementById('guia-panel-video');
          if (videoPanel) {
            var videoTop = videoPanel.getBoundingClientRect().top + window.scrollY - 100;
            window.scrollTo({ top: videoTop, behavior: 'smooth' });
          }
          return;
        }
        if (action === 'share') {
          var title = btn.getAttribute('data-share-title') || document.title;
          var url = window.location.href;
          if (navigator.share) {
            navigator.share({ title: title, url: url }).catch(function () {});
          } else if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(url).then(function () {
              alert('Enlace copiado al portapapeles');
            });
          } else {
            window.prompt('Copia este enlace:', url);
          }
          return;
        }
        if (action === 'claim') {
          var logged = btn.getAttribute('data-usuario-logueado') === '1';
          if (!logged) {
            var loginUrl = btn.getAttribute('data-login-url') || '/login';
            window.location.href = loginUrl;
            return;
          }
          openAsociarModal();
        }
      });
    });
  }

  function getAsociarModal() {
    return document.getElementById('guia-asociar-modal');
  }

  function showAsociarPanel(panel) {
    var codigo = document.getElementById('guia-asociar-panel-codigo');
    var solicitud = document.getElementById('guia-asociar-panel-solicitud');
    if (codigo) codigo.hidden = panel !== 'codigo';
    if (solicitud) solicitud.hidden = panel !== 'solicitud';
  }

  function setSolicitarMsg(text, isError) {
    var el = document.getElementById('guia-solicitar-msg');
    if (!el) return;
    if (!text) {
      el.hidden = true;
      el.textContent = '';
      el.classList.remove('is-error', 'is-success');
      return;
    }
    el.hidden = false;
    el.textContent = text;
    el.classList.toggle('is-error', !!isError);
    el.classList.toggle('is-success', !isError);
  }

  var solicitarCooldownTimer = null;
  var solicitarCooldownUntil = 0;

  function formatSolicitarCooldown(seg) {
    seg = Math.max(0, Math.ceil(seg));
    if (seg >= 60) {
      var min = Math.ceil(seg / 60);
      return 'Debes esperar ' + min + ' minuto' + (min === 1 ? '' : 's') + ' antes de enviar otra solicitud.';
    }
    return 'Debes esperar ' + seg + ' segundo' + (seg === 1 ? '' : 's') + ' antes de enviar otra solicitud.';
  }

  function getSolicitarCooldownRestante() {
    if (!solicitarCooldownUntil) return 0;
    return Math.max(0, Math.ceil((solicitarCooldownUntil - Date.now()) / 1000));
  }

  function syncSolicitarCooldownFromRoot() {
    var root = document.getElementById('guia-lugar-root');
    if (!root) return;
    var restante = parseInt(root.getAttribute('data-solicitar-retry-after') || '0', 10);
    if (restante > 0) {
      solicitarCooldownUntil = Date.now() + (restante * 1000);
    }
  }

  function setSolicitarCooldown(seconds) {
    var root = document.getElementById('guia-lugar-root');
    var seg = Math.max(0, parseInt(seconds, 10) || 0);
    if (root) {
      root.setAttribute('data-solicitar-retry-after', String(seg));
    }
    if (seg <= 0) {
      solicitarCooldownUntil = 0;
      clearSolicitarCooldownTimer();
      applySolicitarCooldownUi();
      return;
    }
    solicitarCooldownUntil = Date.now() + (seg * 1000);
    applySolicitarCooldownUi();
    startSolicitarCooldownTimer();
  }

  function clearSolicitarCooldownTimer() {
    if (solicitarCooldownTimer) {
      clearInterval(solicitarCooldownTimer);
      solicitarCooldownTimer = null;
    }
  }

  function startSolicitarCooldownTimer() {
    clearSolicitarCooldownTimer();
    solicitarCooldownTimer = setInterval(function () {
      applySolicitarCooldownUi();
      if (getSolicitarCooldownRestante() <= 0) {
        clearSolicitarCooldownTimer();
      }
    }, 1000);
  }

  function applySolicitarCooldownUi() {
    var root = document.getElementById('guia-lugar-root');
    var btn = document.getElementById('guia-solicitar-submit');
    var restante = getSolicitarCooldownRestante();
    if (root) {
      root.setAttribute('data-solicitar-retry-after', String(restante));
    }
    if (!btn) return;
    if (restante > 0) {
      if (!btn.classList.contains('is-loading')) {
        btn.disabled = true;
        setSolicitarMsg(formatSolicitarCooldown(restante), true);
      }
      return;
    }
    if (!btn.classList.contains('is-loading')) {
      btn.disabled = false;
      var msgEl = document.getElementById('guia-solicitar-msg');
      if (msgEl && msgEl.classList.contains('is-error') && /esperar/i.test(msgEl.textContent || '')) {
        setSolicitarMsg('', false);
      }
    }
  }

  function setSolicitarSubmitLoading(btn, loading) {
    if (!btn) return;
    if (!btn.dataset.defaultLabel) {
      btn.dataset.defaultLabel = btn.innerHTML;
    }
    if (loading) {
      btn.disabled = true;
      btn.classList.add('is-loading');
      btn.innerHTML = '<i class="fas fa-spinner fa-spin" aria-hidden="true"></i><span>Enviando...</span>';
      return;
    }
    btn.classList.remove('is-loading');
    btn.innerHTML = btn.dataset.defaultLabel || 'Enviar solicitud';
    if (getSolicitarCooldownRestante() > 0) {
      btn.disabled = true;
    } else {
      btn.disabled = false;
    }
  }

  function refreshAsociarCaptcha() {
    var img = document.getElementById('guia-asociar-captcha-img');
    if (img) img.src = '/includes/captcha.php?t=' + Date.now();
    var input = document.getElementById('guia-asociar-captcha');
    if (input) input.value = '';
  }

  function setAsociarCaptchaVisible(visible) {
    var wrap = document.getElementById('guia-asociar-captcha-wrap');
    var input = document.getElementById('guia-asociar-captcha');
    if (!wrap) return;
    if (visible) {
      wrap.hidden = false;
      if (input) input.required = true;
      refreshAsociarCaptcha();
    } else {
      wrap.hidden = true;
      if (input) {
        input.required = false;
        input.value = '';
      }
    }
  }

  function setAsociarMsg(text, isError) {
    var el = document.getElementById('guia-asociar-msg');
    if (!el) return;
    if (!text) {
      el.hidden = true;
      el.textContent = '';
      el.classList.remove('is-error', 'is-success');
      return;
    }
    el.hidden = false;
    el.textContent = text;
    el.classList.toggle('is-error', !!isError);
    el.classList.toggle('is-success', !isError);
  }

  function openAsociarModal() {
    var modal = getAsociarModal();
    if (!modal) return;
    var root = document.getElementById('guia-lugar-root');
    var input = document.getElementById('guia-asociar-codigo');
    showAsociarPanel('codigo');
    if (input) {
      input.value = '';
      setTimeout(function () { input.focus(); }, 50);
    }
    setAsociarMsg('', false);
    setSolicitarMsg('', false);
    syncSolicitarCooldownFromRoot();
    applySolicitarCooldownUi();
    if (getSolicitarCooldownRestante() > 0) {
      startSolicitarCooldownTimer();
    }
    setSolicitarSubmitLoading(document.getElementById('guia-solicitar-submit'), false);
    if (root && root.getAttribute('data-need-captcha') === '1') {
      setAsociarCaptchaVisible(true);
    }
    modal.hidden = false;
    document.body.classList.add('guia-asociar-modal-open');
  }

  function closeAsociarModal() {
    var modal = getAsociarModal();
    if (!modal || modal.hidden) return;
    modal.hidden = true;
    document.body.classList.remove('guia-asociar-modal-open');
    setAsociarMsg('', false);
    setSolicitarMsg('', false);
    showAsociarPanel('codigo');
    var submitBtn = document.getElementById('guia-asociar-submit');
    setAsociarSubmitLoading(submitBtn, false);
    setSolicitarSubmitLoading(document.getElementById('guia-solicitar-submit'), false);
  }

  function setAsociarSubmitLoading(btn, loading) {
    if (!btn) return;
    if (!btn.dataset.defaultLabel) {
      btn.dataset.defaultLabel = btn.innerHTML;
    }
    if (loading) {
      btn.disabled = true;
      btn.classList.add('is-loading');
      btn.innerHTML = '<i class="fas fa-spinner fa-spin" aria-hidden="true"></i><span>Validando...</span>';
      return;
    }
    btn.disabled = false;
    btn.classList.remove('is-loading');
    btn.innerHTML = btn.dataset.defaultLabel || 'Asociar perfil';
  }

  function initAsociarModal() {
    var modal = getAsociarModal();
    if (!modal || modal.dataset.bound === '1') return;
    modal.dataset.bound = '1';

    modal.querySelectorAll('[data-guia-asociar-close]').forEach(function (el) {
      el.addEventListener('click', closeAsociarModal);
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') closeAsociarModal();
    });

    var refreshBtn = document.getElementById('guia-asociar-captcha-refresh');
    if (refreshBtn) {
      refreshBtn.addEventListener('click', function () {
        refreshAsociarCaptcha();
      });
    }

    var form = document.getElementById('guia-asociar-form');
    var root = document.getElementById('guia-lugar-root');
    if (!form || !root) return;

    var showSolicitudBtn = document.getElementById('guia-asociar-show-solicitud');
    if (showSolicitudBtn) {
      showSolicitudBtn.addEventListener('click', function () {
        showAsociarPanel('solicitud');
        setSolicitarMsg('', false);
        syncSolicitarCooldownFromRoot();
        applySolicitarCooldownUi();
        if (getSolicitarCooldownRestante() > 0) {
          startSolicitarCooldownTimer();
        }
        var emailInput = document.getElementById('guia-solicitar-email');
        if (emailInput && getSolicitarCooldownRestante() <= 0) {
          setTimeout(function () { emailInput.focus(); }, 50);
        }
      });
    }

    var backSolicitudBtn = document.getElementById('guia-solicitar-back');
    if (backSolicitudBtn) {
      backSolicitudBtn.addEventListener('click', function () {
        showAsociarPanel('codigo');
        setSolicitarMsg('', false);
        var codigoInput = document.getElementById('guia-asociar-codigo');
        if (codigoInput) {
          setTimeout(function () { codigoInput.focus(); }, 50);
        }
      });
    }

    var solicitudForm = document.getElementById('guia-solicitar-codigo-form');
    if (solicitudForm) {
      solicitudForm.addEventListener('submit', function (e) {
        e.preventDefault();
        var idPunto = parseInt(root.getAttribute('data-id-punto') || '0', 10);
        var emailInput = document.getElementById('guia-solicitar-email');
        var email = emailInput ? String(emailInput.value || '').trim() : '';
        var restante = getSolicitarCooldownRestante();
        if (restante > 0) {
          setSolicitarMsg(formatSolicitarCooldown(restante), true);
          applySolicitarCooldownUi();
          return;
        }
        if (!idPunto) {
          setSolicitarMsg('Punto turístico no válido.', true);
          return;
        }
        if (!email || email.indexOf('@') < 1) {
          setSolicitarMsg('Ingresa un correo electrónico válido.', true);
          return;
        }

        var submitBtn = document.getElementById('guia-solicitar-submit');
        setSolicitarSubmitLoading(submitBtn, true);
        setSolicitarMsg('Enviando solicitud…', false);

        var fd = new FormData();
        fd.append('id_punto', String(idPunto));
        fd.append('email', email);
        fd.append('csrf_token', window.CSRF_TOKEN || '');

        fetch('/models/guia_solicitar_codigo.php', {
          method: 'POST',
          body: fd,
          credentials: 'same-origin',
        })
          .then(function (r) { return r.json(); })
          .then(function (json) {
            if (!json.ok) {
              if (json.retry_after) {
                setSolicitarCooldown(json.retry_after);
              } else {
                setSolicitarSubmitLoading(submitBtn, false);
              }
              setSolicitarMsg(json.msg || 'No se pudo enviar la solicitud.', true);
              return;
            }
            var cooldown = parseInt(json.retry_after || json.cooldown_seconds || '0', 10) || 300;
            setSolicitarSubmitLoading(submitBtn, false);
            setSolicitarCooldown(cooldown);
            setSolicitarMsg(json.msg || 'Solicitud enviada correctamente.', false);
            setTimeout(function () {
              showAsociarPanel('codigo');
              setAsociarMsg(json.msg || 'Solicitud enviada. Podrás volver a solicitar en unos minutos si hace falta.', false);
            }, 1200);
          })
          .catch(function () {
            setSolicitarMsg('Error de conexión. Inténtalo de nuevo.', true);
            setSolicitarSubmitLoading(submitBtn, false);
          });
      });
    }

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var idPunto = parseInt(root.getAttribute('data-id-punto') || '0', 10);
      var codigoInput = document.getElementById('guia-asociar-codigo');
      var codigo = codigoInput ? String(codigoInput.value || '').trim().toUpperCase() : '';
      if (!idPunto || codigo.length < 6) {
        setAsociarMsg('Ingresa un código de asociación válido.', true);
        return;
      }

      var captchaWrap = document.getElementById('guia-asociar-captcha-wrap');
      var captchaInput = document.getElementById('guia-asociar-captcha');
      var captchaVisible = captchaWrap && !captchaWrap.hidden;
      var captcha = captchaInput ? String(captchaInput.value || '').trim() : '';
      if (captchaVisible && captcha === '') {
        setAsociarMsg('Ingresa el código de seguridad (captcha).', true);
        return;
      }

      var submitBtn = document.getElementById('guia-asociar-submit');
      setAsociarSubmitLoading(submitBtn, true);
      setAsociarMsg('Validando código…', false);

      var fd = new FormData();
      fd.append('id_punto', String(idPunto));
      fd.append('codigo', codigo);
      fd.append('csrf_token', window.CSRF_TOKEN || '');
      if (captchaVisible) {
        fd.append('captcha', captcha);
      }

      fetch('/models/guia_asociar_codigo.php', {
        method: 'POST',
        body: fd,
        credentials: 'same-origin',
      })
        .then(function (r) { return r.json(); })
        .then(function (json) {
          if (!json.ok) {
            setAsociarMsg(json.msg || 'No se pudo asociar el perfil.', true);
            if (json.need_captcha) {
              setAsociarCaptchaVisible(true);
              if (root) root.setAttribute('data-need-captcha', '1');
            } else if (captchaVisible) {
              refreshAsociarCaptcha();
            }
            setAsociarSubmitLoading(submitBtn, false);
            return;
          }
          setAsociarCaptchaVisible(false);
          setAsociarMsg(json.msg || 'Perfil asociado correctamente.', false);
          setTimeout(function () {
            window.location.href = json.redirect || '/cuenta/mi_guia';
          }, 900);
        })
        .catch(function () {
          setAsociarMsg('Error de conexión. Inténtalo de nuevo.', true);
          setAsociarSubmitLoading(submitBtn, false);
        });
    });
  }

  var galleryZoom = {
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

  function getGalleryStage(modal) {
    return modal ? modal.querySelector('.afiliado-gallery-modal__stage') : null;
  }

  function getGalleryImg(modal) {
    return modal ? modal.querySelector('.afiliado-gallery-modal__img') : null;
  }

  function applyGalleryZoom(modal) {
    var stage = getGalleryStage(modal);
    var img = getGalleryImg(modal);
    var zoomBtn = modal ? modal.querySelector('.afiliado-gallery-modal__zoom') : null;
    if (!stage || !img) return;

    var zoomed = galleryZoom.scale > 1.01;
    if (!zoomed) {
      galleryZoom.x = 0;
      galleryZoom.y = 0;
    }

    img.style.transform =
      'translate(' + galleryZoom.x + 'px, ' + galleryZoom.y + 'px) scale(' + galleryZoom.scale + ')';
    stage.classList.toggle('is-zoomed', zoomed);
    stage.classList.toggle('is-dragging', galleryZoom.dragging);
    if (zoomBtn) {
      zoomBtn.setAttribute('aria-pressed', zoomed ? 'true' : 'false');
      zoomBtn.setAttribute('aria-label', zoomed ? 'Alejar imagen' : 'Acercar imagen');
      var icon = zoomBtn.querySelector('i');
      if (icon) {
        icon.className = zoomed ? 'fa-solid fa-magnifying-glass-minus' : 'fa-solid fa-magnifying-glass-plus';
      }
    }
  }

  function resetGalleryZoom(modal) {
    galleryZoom.scale = 1;
    galleryZoom.x = 0;
    galleryZoom.y = 0;
    galleryZoom.dragging = false;
    applyGalleryZoom(modal);
  }

  function toggleGalleryZoom(modal) {
    if (galleryZoom.scale > 1.01) {
      resetGalleryZoom(modal);
      return;
    }
    galleryZoom.scale = Math.min(galleryZoom.max, 2);
    applyGalleryZoom(modal);
  }

  function bindGalleryZoom(modal) {
    if (!modal || modal.dataset.zoomBound === '1') return;
    modal.dataset.zoomBound = '1';

    var stage = getGalleryStage(modal);
    var zoomBtn = modal.querySelector('.afiliado-gallery-modal__zoom');
    if (!stage) return;

    if (zoomBtn) {
      zoomBtn.addEventListener('click', function (e) {
        e.preventDefault();
        e.stopPropagation();
        toggleGalleryZoom(modal);
      });
    }

    stage.addEventListener('click', function (e) {
      if (e.target.closest('[data-afiliado-gallery-close], .afiliado-gallery-modal__zoom')) return;
      if (galleryZoom.dragging) return;
      toggleGalleryZoom(modal);
    });

    stage.addEventListener('wheel', function (e) {
      if (modal.hidden) return;
      e.preventDefault();
      var next = galleryZoom.scale + (e.deltaY < 0 ? galleryZoom.step : -galleryZoom.step);
      galleryZoom.scale = Math.max(galleryZoom.min, Math.min(galleryZoom.max, next));
      applyGalleryZoom(modal);
    }, { passive: false });

    stage.addEventListener('pointerdown', function (e) {
      if (galleryZoom.scale <= 1.01) return;
      if (e.target.closest('[data-afiliado-gallery-close], .afiliado-gallery-modal__zoom')) return;
      galleryZoom.dragging = true;
      galleryZoom.startX = e.clientX;
      galleryZoom.startY = e.clientY;
      galleryZoom.originX = galleryZoom.x;
      galleryZoom.originY = galleryZoom.y;
      stage.setPointerCapture(e.pointerId);
      applyGalleryZoom(modal);
    });

    stage.addEventListener('pointermove', function (e) {
      if (!galleryZoom.dragging) return;
      galleryZoom.x = galleryZoom.originX + (e.clientX - galleryZoom.startX);
      galleryZoom.y = galleryZoom.originY + (e.clientY - galleryZoom.startY);
      applyGalleryZoom(modal);
    });

    function endDrag(e) {
      if (!galleryZoom.dragging) return;
      galleryZoom.dragging = false;
      try { stage.releasePointerCapture(e.pointerId); } catch (err) { /* noop */ }
      applyGalleryZoom(modal);
    }

    stage.addEventListener('pointerup', endDrag);
    stage.addEventListener('pointercancel', endDrag);
  }

  function ensureGalleryModal() {
    var modal = document.getElementById('afiliado-gallery-modal');
    if (modal) {
      if (!modal.querySelector('.afiliado-gallery-modal__stage') || !modal.querySelector('.afiliado-gallery-modal__zoom')) {
        var box = modal.querySelector('.afiliado-gallery-modal__box');
        var oldImg = modal.querySelector('.afiliado-gallery-modal__img');
        if (box) {
          if (!modal.querySelector('.afiliado-gallery-modal__zoom')) {
            var zoomBtn = document.createElement('button');
            zoomBtn.type = 'button';
            zoomBtn.className = 'afiliado-gallery-modal__zoom';
            zoomBtn.setAttribute('aria-label', 'Acercar imagen');
            zoomBtn.setAttribute('aria-pressed', 'false');
            zoomBtn.innerHTML = '<i class="fa-solid fa-magnifying-glass-plus" aria-hidden="true"></i>';
            box.insertBefore(zoomBtn, box.firstChild);
          }
          if (!modal.querySelector('.afiliado-gallery-modal__stage') && oldImg) {
            var stage = document.createElement('div');
            stage.className = 'afiliado-gallery-modal__stage';
            oldImg.parentNode.insertBefore(stage, oldImg);
            stage.appendChild(oldImg);
          }
        }
      }
      bindGalleryZoom(modal);
      return modal;
    }

    modal = document.createElement('div');
    modal.id = 'afiliado-gallery-modal';
    modal.className = 'afiliado-gallery-modal';
    modal.setAttribute('role', 'dialog');
    modal.setAttribute('aria-modal', 'true');
    modal.setAttribute('aria-label', 'Imagen ampliada');
    modal.hidden = true;
    modal.innerHTML =
      '<div class="afiliado-gallery-modal__backdrop" data-afiliado-gallery-close aria-hidden="true"></div>' +
      '<div class="afiliado-gallery-modal__box">' +
        '<button type="button" class="afiliado-gallery-modal__zoom" aria-label="Acercar imagen" aria-pressed="false">' +
          '<i class="fa-solid fa-magnifying-glass-plus" aria-hidden="true"></i>' +
        '</button>' +
        '<button type="button" class="afiliado-gallery-modal__close" data-afiliado-gallery-close aria-label="Cerrar imagen">' +
          '<i class="fa-solid fa-xmark" aria-hidden="true"></i>' +
        '</button>' +
        '<div class="afiliado-gallery-modal__stage">' +
          '<img class="afiliado-gallery-modal__img" src="" alt="">' +
        '</div>' +
      '</div>';

    document.body.appendChild(modal);

    modal.querySelectorAll('[data-afiliado-gallery-close]').forEach(function (el) {
      el.addEventListener('click', closeGalleryModal);
    });

    modal.addEventListener('click', function (e) {
      if (e.target === modal || e.target.classList.contains('afiliado-gallery-modal__backdrop')) {
        closeGalleryModal();
      }
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') closeGalleryModal();
    });

    bindGalleryZoom(modal);
    return modal;
  }

  function openGalleryModal(src, alt) {
    var modal = ensureGalleryModal();
    var img = getGalleryImg(modal);
    if (!img) return;
    img.src = src;
    img.alt = alt || 'Imagen de galería';
    resetGalleryZoom(modal);
    modal.hidden = false;
    document.body.classList.add('afiliado-gallery-modal-open');
    var closeBtn = modal.querySelector('.afiliado-gallery-modal__close');
    if (closeBtn) closeBtn.focus();
  }

  function closeGalleryModal() {
    var modal = document.getElementById('afiliado-gallery-modal');
    if (!modal || modal.hidden) return;
    modal.hidden = true;
    document.body.classList.remove('afiliado-gallery-modal-open');
    resetGalleryZoom(modal);
    var img = getGalleryImg(modal);
    if (img) {
      img.removeAttribute('src');
      img.alt = '';
    }
  }

  function initGallery() {
    var root = document.getElementById('guia-lugar-root');
    if (!root) return;

    root.querySelectorAll('.afiliado-gallery').forEach(function (gallery) {
      if (gallery.dataset.galleryBound) return;
      gallery.dataset.galleryBound = '1';
      gallery.addEventListener('click', function (e) {
        var slide = e.target.closest('.afiliado-gallery__slide');
        if (!slide) return;
        e.preventDefault();
        var img = slide.querySelector('img');
        var src = slide.getAttribute('data-src') || (img && img.getAttribute('src')) || '';
        if (!src) return;
        openGalleryModal(src, img ? img.alt : '');
      });
    });
  }

  function hasCoords(lat, lng) {
    return Number.isFinite(lat) && Number.isFinite(lng) && lat !== 0 && lng !== 0;
  }

  function renderMap() {
    var root = document.getElementById('guia-lugar-root');
    if (!root || !window.google || !window.google.maps) return;

    var lat = parseFloat(root.getAttribute('data-lat') || '');
    var lng = parseFloat(root.getAttribute('data-lng') || '');
    var nombre = root.getAttribute('data-nombre') || '';
    if (!hasCoords(lat, lng)) return;

    var pos = { lat: lat, lng: lng };
    var mapTargets = [
      { el: document.getElementById('guia-lugar-mapa'), key: 'main' },
      { el: document.getElementById('guia-lugar-mapa-inicio'), key: 'inicio' },
    ];

    mapTargets.forEach(function (target) {
      var mapEl = target.el;
      if (!mapEl) return;

      var storeKey = target.key;
      if (!window._guiaLugarMaps) window._guiaLugarMaps = {};
      if (!window._guiaLugarMarkers) window._guiaLugarMarkers = {};

      if (window._guiaLugarMaps[storeKey] && mapEl.dataset.mapReady === '1') {
        window._guiaLugarMaps[storeKey].setCenter(pos);
        if (window._guiaLugarMarkers[storeKey]) {
          window._guiaLugarMarkers[storeKey].setPosition(pos);
        }
        google.maps.event.trigger(window._guiaLugarMaps[storeKey], 'resize');
        return;
      }

      var map = new google.maps.Map(mapEl, {
        center: pos,
        zoom: 16,
        mapTypeControl: false,
        streetViewControl: true,
        fullscreenControl: true,
        gestureHandling: 'cooperative',
      });

      window._guiaLugarMarkers[storeKey] = new google.maps.Marker({
        position: pos,
        map: map,
        title: nombre,
      });
      window._guiaLugarMaps[storeKey] = map;
      mapEl.dataset.mapReady = '1';

      setTimeout(function () {
        google.maps.event.trigger(map, 'resize');
        map.setCenter(pos);
      }, 300);
    });

    if (window._guiaLugarMap && window._guiaLugarMarker) {
      window._guiaLugarMap = window._guiaLugarMaps.main || window._guiaLugarMap;
      window._guiaLugarMarker = window._guiaLugarMarkers.main || window._guiaLugarMarker;
    }
  }

  function initMap() {
    if (window.__guiaLugarGoogleMapsReady) {
      renderMap();
      return;
    }
    window._onGuiaLugarGoogleMapsReady = renderMap;
  }

  document.addEventListener('DOMContentLoaded', function () {
    if (!document.getElementById('guia-lugar-root')) return;
    syncSolicitarCooldownFromRoot();
    initTabs();
    initCoverActions();
    initAsociarModal();
    initGallery();
    initGuiaYtGallery();
    loadGuia360Iframes();
    initMap();

    window.addEventListener('chincha:consent', function (ev) {
      if (ev && ev.detail && ev.detail.choice === 'terceros') {
        loadGuia360Iframes();
        initMap();
      }
    });

    var root = document.getElementById('guia-lugar-root');
    var idPunto = parseInt(root.getAttribute('data-id-punto') || '0', 10);
    if (idPunto > 0) {
      registrarVisitaGuia(idPunto);
    }

    if (root.getAttribute('data-abrir-asociar') === '1') {
      openAsociarModal();
    }

    if (root && typeof window.initGuiaPublicacionesFeed === 'function') {
      window.initGuiaPublicacionesFeed({
        id_punto: parseInt(root.getAttribute('data-id-punto') || '0', 10),
        puede_publicar: root.getAttribute('data-puede-publicar') === '1',
        nombre: root.getAttribute('data-nombre') || '',
        url_imagen: '',
      });
    }
  });
})();
