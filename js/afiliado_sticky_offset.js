/**
 * Offset sticky para menú de pestañas en fichas (afiliado, guía turística).
 * Define --afiliado-tabs-sticky-top según la altura real de header.site-header.
 */
(function () {
  'use strict';

  function updateAfiliadoHeaderStickyOffset() {
    var header = document.querySelector('header.site-header');
    if (!header) return;
    var h = Math.ceil(header.getBoundingClientRect().height) - 1;
    if (h > 0) {
      document.documentElement.style.setProperty('--afiliado-tabs-sticky-top', h + 'px');
    }
  }

  function bindAfiliadoStickyResize() {
    if (window._afiliadoStickyResizeBound) return;
    window._afiliadoStickyResizeBound = true;
    var resizeTimer;
    window.addEventListener('resize', function () {
      clearTimeout(resizeTimer);
      resizeTimer = setTimeout(updateAfiliadoHeaderStickyOffset, 100);
    });
  }

  window.updateAfiliadoHeaderStickyOffset = updateAfiliadoHeaderStickyOffset;

  window.initAfiliadoStickyTabsOffset = function () {
    if (!document.querySelector('.afiliado-tabs--sticky')) return;
    updateAfiliadoHeaderStickyOffset();
    bindAfiliadoStickyResize();
    requestAnimationFrame(updateAfiliadoHeaderStickyOffset);
  };

  document.addEventListener('DOMContentLoaded', function () {
    window.initAfiliadoStickyTabsOffset();
  });
})();
