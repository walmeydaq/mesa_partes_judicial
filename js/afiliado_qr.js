/**
 * Modal QR de ficha / catálogo de afiliado.
 * Requiere QRCode (themes/chincha/assets/vendor/qrcode/qrcode.min.js).
 * API: window.openAfiliadoQr({ slug, nombre, url, fileBase, lead, shareLabel })
 */
(function () {
  'use strict';

  var MODAL_ID = 'afiliado-qr-modal';
  var qrInstance = null;
  var current = { slug: '', nombre: '', url: '', fileBase: '' };

  function esc(str) {
    return String(str == null ? '' : str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function absoluteUrl(urlOrSlug) {
    var raw = String(urlOrSlug || '').trim();
    if (!raw) return '';
    if (/^https?:\/\//i.test(raw)) return raw;
    var path = raw.charAt(0) === '/' ? raw : ('/' + raw.replace(/^\/+/, ''));
    // Perfil /{slug}/ → slash final; catálogo /{slug}/catalogo → sin forzar slash
    var isCatalogo = /\/catalogo\/?$/i.test(path);
    if (!isCatalogo && path.charAt(path.length - 1) !== '/') {
      path += '/';
    }
    if (isCatalogo) {
      path = path.replace(/\/+$/, '');
    }
    return window.location.origin + path;
  }

  function ensureModal() {
    var existing = document.getElementById(MODAL_ID);
    if (existing) return existing;

    var wrap = document.createElement('div');
    wrap.id = MODAL_ID;
    wrap.className = 'afiliado-qr-modal';
    wrap.setAttribute('role', 'dialog');
    wrap.setAttribute('aria-modal', 'true');
    wrap.setAttribute('aria-labelledby', 'afiliado-qr-modal-title');
    wrap.hidden = true;
    wrap.innerHTML =
      '<div class="afiliado-qr-modal__backdrop" data-afiliado-qr-close></div>' +
      '<div class="afiliado-qr-modal__dialog">' +
        '<button type="button" class="afiliado-qr-modal__close" data-afiliado-qr-close aria-label="Cerrar">&times;</button>' +
        '<div class="afiliado-qr-modal__print">' +
          '<h2 id="afiliado-qr-modal-title" class="afiliado-qr-modal__title"></h2>' +
          '<p class="afiliado-qr-modal__lead" id="afiliado-qr-lead">Escanea este código para abrir el enlace</p>' +
          '<div class="afiliado-qr-modal__canvas-wrap" id="afiliado-qr-canvas"></div>' +
          '<p class="afiliado-qr-modal__url" id="afiliado-qr-url"></p>' +
        '</div>' +
        '<div class="afiliado-qr-modal__actions">' +
          '<button type="button" class="afiliado-qr-modal__btn afiliado-qr-modal__btn--primary" id="afiliado-qr-download">' +
            '<i class="fa-solid fa-download" aria-hidden="true"></i> Descargar PNG' +
          '</button>' +
          '<button type="button" class="afiliado-qr-modal__btn" id="afiliado-qr-print">' +
            '<i class="fa-solid fa-print" aria-hidden="true"></i> Imprimir' +
          '</button>' +
          '<a class="afiliado-qr-modal__btn afiliado-qr-modal__btn--wa" id="afiliado-qr-whatsapp" href="#" target="_blank" rel="noopener noreferrer">' +
            '<i class="fa-brands fa-whatsapp" aria-hidden="true"></i> WhatsApp' +
          '</a>' +
          '<button type="button" class="afiliado-qr-modal__btn" id="afiliado-qr-copy">' +
            '<i class="fa-regular fa-copy" aria-hidden="true"></i> Copiar enlace' +
          '</button>' +
        '</div>' +
        '<p class="afiliado-qr-modal__hint" id="afiliado-qr-hint" hidden></p>' +
      '</div>';

    document.body.appendChild(wrap);

    wrap.addEventListener('click', function (e) {
      var t = e.target;
      if (t && t.closest && t.closest('[data-afiliado-qr-close]')) {
        closeAfiliadoQr();
      }
    });

    document.getElementById('afiliado-qr-download').addEventListener('click', downloadPng);
    document.getElementById('afiliado-qr-print').addEventListener('click', function () {
      window.print();
    });
    document.getElementById('afiliado-qr-copy').addEventListener('click', copyLink);

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && !wrap.hidden) closeAfiliadoQr();
    });

    return wrap;
  }

  function getQrCanvas() {
    var box = document.getElementById('afiliado-qr-canvas');
    if (!box) return null;
    return box.querySelector('canvas') || box.querySelector('img');
  }

  function downloadPng() {
    var el = getQrCanvas();
    if (!el) return;
    var dataUrl = '';
    if (el.tagName === 'CANVAS') {
      dataUrl = el.toDataURL('image/png');
    } else if (el.tagName === 'IMG') {
      dataUrl = el.src;
    }
    if (!dataUrl) return;
    var a = document.createElement('a');
    a.href = dataUrl;
    a.download = (current.fileBase || current.slug || 'afiliado') + '-qr.png';
    document.body.appendChild(a);
    a.click();
    a.remove();
  }

  function copyLink() {
    var url = current.url;
    var hint = document.getElementById('afiliado-qr-hint');
    function show(msg, ok) {
      if (!hint) return;
      hint.hidden = false;
      hint.textContent = msg;
      hint.className = 'afiliado-qr-modal__hint' + (ok ? ' is-ok' : ' is-err');
      setTimeout(function () { hint.hidden = true; }, 2500);
    }
    if (!url) {
      show('No hay enlace para copiar.', false);
      return;
    }
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(url).then(function () {
        show('Enlace copiado.', true);
      }).catch(function () {
        fallbackCopy(url, show);
      });
    } else {
      fallbackCopy(url, show);
    }
  }

  function fallbackCopy(url, show) {
    try {
      var ta = document.createElement('textarea');
      ta.value = url;
      ta.setAttribute('readonly', '');
      ta.style.position = 'fixed';
      ta.style.left = '-9999px';
      document.body.appendChild(ta);
      ta.select();
      document.execCommand('copy');
      ta.remove();
      show('Enlace copiado.', true);
    } catch (e) {
      show('No se pudo copiar el enlace.', false);
    }
  }

  function renderQr(url) {
    var box = document.getElementById('afiliado-qr-canvas');
    if (!box) return;
    box.innerHTML = '';
    if (typeof QRCode === 'undefined') {
      box.innerHTML = '<p class="afiliado-qr-modal__error">No se pudo cargar el generador de QR.</p>';
      return;
    }
    qrInstance = new QRCode(box, {
      text: url,
      width: 256,
      height: 256,
      colorDark: '#111111',
      colorLight: '#ffffff',
      correctLevel: QRCode.CorrectLevel.M
    });
  }

  function closeAfiliadoQr() {
    var modal = document.getElementById(MODAL_ID);
    if (!modal) return;
    modal.hidden = true;
    document.body.classList.remove('afiliado-qr-modal-open');
  }

  function openAfiliadoQr(opts) {
    opts = opts || {};
    var slug = String(opts.slug || '').replace(/^\/+|\/+$/g, '');
    var fileBase = String(opts.fileBase || slug || 'afiliado').replace(/[^\w.-]+/g, '-');
    var nombre = String(opts.nombre || 'Negocio').trim() || 'Negocio';
    var url = absoluteUrl(opts.url || (slug ? '/' + slug + '/' : ''));
    if (!url) return;

    var lead = String(opts.lead || '').trim()
      || (opts.kind === 'catalogo'
        ? 'Escanea este código para abrir el catálogo'
        : 'Escanea este código para abrir la ficha del negocio');
    var shareLabel = String(opts.shareLabel || '').trim()
      || (opts.kind === 'catalogo' ? 'Mira el catálogo de ' : 'Mira la ficha de ');

    current = { slug: slug, nombre: nombre, url: url, fileBase: fileBase };
    var modal = ensureModal();
    document.getElementById('afiliado-qr-modal-title').textContent = nombre;
    document.getElementById('afiliado-qr-lead').textContent = lead;
    var urlEl = document.getElementById('afiliado-qr-url');
    urlEl.innerHTML = '<a href="' + esc(url) + '" target="_blank" rel="noopener noreferrer">' + esc(url) + '</a>';

    var wa = document.getElementById('afiliado-qr-whatsapp');
    wa.href = 'https://wa.me/?text=' + encodeURIComponent(shareLabel + nombre + ': ' + url);

    renderQr(url);
    modal.hidden = false;
    document.body.classList.add('afiliado-qr-modal-open');
  }

  window.openAfiliadoQr = openAfiliadoQr;
  window.closeAfiliadoQr = closeAfiliadoQr;
})();
