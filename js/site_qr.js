/**
 * Botón QR del sitio en cabecera (junto al mapa del sitio).
 * Requiere openAfiliadoQr (js/afiliado_qr.js + qrcode.min.js).
 */
(function () {
  'use strict';

  function bindSiteQrButtons() {
    document.querySelectorAll('[data-site-qr]').forEach(function (btn) {
      if (btn.dataset.boundSiteQr === '1') return;
      btn.dataset.boundSiteQr = '1';
      btn.addEventListener('click', function () {
        if (typeof window.openAfiliadoQr !== 'function') return;
        var url = btn.getAttribute('data-url') || (window.location.origin + '/');
        var nombre = btn.getAttribute('data-nombre') || 'Chincha.pe';
        window.openAfiliadoQr({
          nombre: nombre,
          url: url,
          fileBase: 'chincha-sitio',
          lead: 'Escanea este código para abrir el sitio',
          shareLabel: 'Visita ',
        });
      });
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', bindSiteQrButtons);
  } else {
    bindSiteQrButtons();
  }
})();
