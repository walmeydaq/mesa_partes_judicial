/**
 * toast.js — aviso flotante bajo el menú principal (sitio público)
 * Uso: showToast('Mensaje'); showToast('Listo', { ok: true });
 */
(function (global) {
  'use strict';

  var timer = null;
  var posBound = false;

  function headerBottom() {
    var header = document.querySelector('header.site-header');
    if (!header) return 12;
    var rect = header.getBoundingClientRect();
    return Math.max(8, Math.round(rect.bottom) + 10);
  }

  function positionEl(el) {
    if (!el) return;
    el.style.top = headerBottom() + 'px';
  }

  function ensureEl() {
    var el = document.getElementById('appToast');
    if (el) return el;
    el = document.createElement('div');
    el.id = 'appToast';
    el.className = 'app-toast';
    el.setAttribute('role', 'status');
    el.setAttribute('aria-live', 'polite');
    document.body.appendChild(el);
    if (!posBound) {
      posBound = true;
      global.addEventListener('resize', function () {
        if (el.classList.contains('is-show')) positionEl(el);
      });
      global.addEventListener('scroll', function () {
        if (el.classList.contains('is-show')) positionEl(el);
      }, { passive: true });
    }
    return el;
  }

  /**
   * @param {string} msg
   * @param {{ ok?: boolean, ms?: number }} [opts]
   */
  function showToast(msg, opts) {
    if (!msg) return;
    opts = opts || {};
    var el = ensureEl();
    el.textContent = String(msg);
    el.classList.toggle('app-toast--ok', opts.ok === true);
    positionEl(el);
    el.classList.add('is-show');
    clearTimeout(timer);
    timer = setTimeout(function () {
      el.classList.remove('is-show');
    }, typeof opts.ms === 'number' ? opts.ms : 2800);
  }

  global.showToast = showToast;
})(window);
