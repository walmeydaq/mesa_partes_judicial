(function () {
  'use strict';

  var root = document.querySelector('[data-mp-gallery]');
  if (!root) return;

  var main = document.getElementById('mp-gallery-main');
  var thumbs = Array.prototype.slice.call(root.querySelectorAll('[data-mp-thumb]'));
  var lightbox = document.getElementById('mp-lightbox');
  var lightboxImg = document.getElementById('mp-lightbox-img');
  var stage = lightbox ? lightbox.querySelector('[data-mp-lightbox-stage]') : null;
  var zoomBtn = lightbox ? lightbox.querySelector('[data-mp-lightbox-zoom]') : null;
  var sources = thumbs.length
    ? thumbs.map(function (t) { return t.getAttribute('data-src') || ''; }).filter(Boolean)
    : (main && main.src ? [main.src] : []);
  var index = 0;
  var scale = 1;
  var tx = 0;
  var ty = 0;
  var dragging = false;
  var startX = 0;
  var startY = 0;
  var originTx = 0;
  var originTy = 0;

  if (!main || !sources.length) return;

  var mainBox = main.closest('.mp-detail__main');

  function setMainLoading(on) {
    if (mainBox) mainBox.classList.toggle('is-loading', !!on);
  }

  function bindMainLoad() {
    main.addEventListener('load', function () { setMainLoading(false); });
    main.addEventListener('error', function () { setMainLoading(false); });
    if (main.complete && main.naturalWidth) setMainLoading(false);
    else setMainLoading(true);
  }

  function setIndex(i) {
    if (!sources.length) return;
    index = (i + sources.length) % sources.length;
    var src = sources[index];
    if (main.getAttribute('src') !== src) {
      setMainLoading(true);
      main.src = src;
    }
    if (lightboxImg) lightboxImg.src = src;
    thumbs.forEach(function (t, n) {
      t.classList.toggle('is-active', n === index);
    });
    resetZoom();
  }

  function resetZoom() {
    scale = 1;
    tx = 0;
    ty = 0;
    applyZoom();
  }

  function applyZoom() {
    if (!lightboxImg || !stage || !zoomBtn) return;
    lightboxImg.style.transform = 'translate(' + tx + 'px,' + ty + 'px) scale(' + scale + ')';
    var zoomed = scale > 1.01;
    stage.classList.toggle('is-zoomed', zoomed);
    zoomBtn.setAttribute('aria-pressed', zoomed ? 'true' : 'false');
    zoomBtn.setAttribute('aria-label', zoomed ? 'Alejar imagen' : 'Acercar imagen');
    var icon = zoomBtn.querySelector('i');
    if (icon) {
      icon.className = zoomed ? 'fas fa-search-minus' : 'fas fa-search-plus';
    }
  }

  function openLightbox() {
    if (!lightbox) return;
    lightbox.hidden = false;
    document.body.classList.add('mp-lightbox-open');
    resetZoom();
    if (lightboxImg) lightboxImg.src = sources[index] || main.src;
  }

  function closeLightbox() {
    if (!lightbox) return;
    lightbox.hidden = true;
    document.body.classList.remove('mp-lightbox-open');
    resetZoom();
  }

  root.querySelectorAll('[data-mp-prev]').forEach(function (btn) {
    btn.addEventListener('click', function (e) {
      e.preventDefault();
      e.stopPropagation();
      setIndex(index - 1);
    });
  });
  root.querySelectorAll('[data-mp-next]').forEach(function (btn) {
    btn.addEventListener('click', function (e) {
      e.preventDefault();
      e.stopPropagation();
      setIndex(index + 1);
    });
  });

  thumbs.forEach(function (btn, n) {
    btn.addEventListener('click', function () {
      setIndex(n);
    });
  });

  var zoomOpen = root.querySelector('[data-mp-zoom]');
  if (zoomOpen) {
    zoomOpen.addEventListener('click', function (e) {
      e.preventDefault();
      e.stopPropagation();
      openLightbox();
    });
  }
  main.addEventListener('click', function () {
    openLightbox();
  });

  if (lightbox) {
    lightbox.querySelectorAll('[data-mp-lightbox-close]').forEach(function (el) {
      el.addEventListener('click', closeLightbox);
    });
  }

  if (zoomBtn) {
    zoomBtn.addEventListener('click', function (e) {
      e.preventDefault();
      e.stopPropagation();
      if (scale > 1.01) {
        resetZoom();
      } else {
        scale = 2;
        applyZoom();
      }
    });
  }

  if (stage) {
    stage.addEventListener('dblclick', function (e) {
      e.preventDefault();
      if (scale > 1.01) resetZoom();
      else {
        scale = 2;
        applyZoom();
      }
    });
    stage.addEventListener('pointerdown', function (e) {
      if (scale <= 1.01) return;
      dragging = true;
      stage.classList.add('is-dragging');
      startX = e.clientX;
      startY = e.clientY;
      originTx = tx;
      originTy = ty;
      try { stage.setPointerCapture(e.pointerId); } catch (err) { /* ignore */ }
    });
    stage.addEventListener('pointermove', function (e) {
      if (!dragging) return;
      tx = originTx + (e.clientX - startX);
      ty = originTy + (e.clientY - startY);
      applyZoom();
    });
    function endDrag() {
      dragging = false;
      if (stage) stage.classList.remove('is-dragging');
    }
    stage.addEventListener('pointerup', endDrag);
    stage.addEventListener('pointercancel', endDrag);
  }

  document.addEventListener('keydown', function (e) {
    if (!lightbox || lightbox.hidden) return;
    if (e.key === 'Escape') closeLightbox();
    if (e.key === 'ArrowLeft') setIndex(index - 1);
    if (e.key === 'ArrowRight') setIndex(index + 1);
  });

  bindMainLoad();
})();
