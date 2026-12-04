(function () {
  'use strict';

  document.addEventListener('DOMContentLoaded', function () {
    var lightbox = document.getElementById('conoce-lightbox');
    var img = document.getElementById('conoce-lightbox-img');
    if (!lightbox || !img) return;

    function openLightbox(src, alt) {
      if (!src) return;
      img.src = src;
      img.alt = alt || '';
      lightbox.hidden = false;
      document.body.classList.add('conoce-lightbox-open');
    }

    function closeLightbox() {
      lightbox.hidden = true;
      img.removeAttribute('src');
      img.alt = '';
      document.body.classList.remove('conoce-lightbox-open');
    }

    document.querySelectorAll('[data-conoce-lightbox]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var src = btn.getAttribute('data-src') || '';
        var thumb = btn.querySelector('img');
        openLightbox(src, thumb ? thumb.getAttribute('alt') || '' : '');
      });
    });

    lightbox.querySelectorAll('[data-conoce-lightbox-close]').forEach(function (el) {
      el.addEventListener('click', closeLightbox);
    });

    document.addEventListener('keydown', function (ev) {
      if (ev.key === 'Escape' && !lightbox.hidden) {
        closeLightbox();
      }
    });
  });
})();
