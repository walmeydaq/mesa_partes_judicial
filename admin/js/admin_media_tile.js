/**
 * admin_media_tile.js — tile 160×160 para carga de imágenes en admin
 */
(function (global) {
  'use strict';

  function resolveUrl(path, urlPrefix) {
    var raw = String(path || '').trim();
    if (!raw) return '';
    if (/^blob:|^data:|^https?:\/\//i.test(raw)) return raw;
    if (raw.indexOf('/') === 0) return raw;
    urlPrefix = urlPrefix || '../../../';
    return urlPrefix + raw.replace(/^\/+/, '');
  }

  function isEmptyImage(path, emptyMarkers) {
    if (!path) return true;
    var s = String(path);
    var markers = emptyMarkers || ['no-image', 'imagen-no-disponible', 'no-disponible'];
    for (var i = 0; i < markers.length; i++) {
      if (s.indexOf(markers[i]) !== -1) return true;
    }
    return false;
  }

  function update(container, path, opts) {
    opts = opts || {};
    if (!container) return;
    var tile = container.querySelector('.admin-media-tile');
    var img = container.querySelector('.admin-media-tile__img');
    var clearBtn = container.querySelector('.admin-media-clear');
    if (!tile || !img) return;

    var raw = String(path || '').trim();
    var isObjectUrl = !!opts.isObjectUrl || /^blob:/i.test(raw);
    var url = isObjectUrl ? raw : resolveUrl(raw, opts.urlPrefix);
    var has = !!url && !isEmptyImage(url, opts.emptyMarkers) && !isEmptyImage(raw, opts.emptyMarkers);

    img.hidden = !has;
    img.src = has ? url : '';
    if (!isObjectUrl) {
      img.setAttribute('data-image-path', has ? raw : '');
    }
    tile.classList.toggle('has-image', has);
    if (clearBtn) clearBtn.hidden = !has;
  }

  function clear(container) {
    if (!container) return { hadSaved: false };
    var input = container.querySelector('input[type="file"]');
    var img = container.querySelector('.admin-media-tile__img');
    var hadSaved = !!(img && (img.getAttribute('data-image-path') || '').trim());
    if (input) input.value = '';
    if (img) {
      img.src = '';
      img.hidden = true;
      img.setAttribute('data-image-path', '');
    }
    var tile = container.querySelector('.admin-media-tile');
    if (tile) tile.classList.remove('has-image');
    var clearBtn = container.querySelector('.admin-media-clear');
    if (clearBtn) clearBtn.hidden = true;
    return { hadSaved: hadSaved };
  }

  function bind(container, options) {
    options = options || {};
    if (!container || container.dataset.mediaTileBound === '1') return;
    container.dataset.mediaTileBound = '1';

    var input = container.querySelector('input[type="file"]');
    var clearBtn = container.querySelector('.admin-media-clear');

    if (input) {
      input.addEventListener('change', function () {
        var file = input.files && input.files[0];
        if (!file) return;
        if (options.previewOnSelect !== false) {
          update(container, URL.createObjectURL(file), { isObjectUrl: true });
        }
        if (typeof options.onChange === 'function') {
          options.onChange(file, input, container);
        }
      });
    }

    if (clearBtn) {
      clearBtn.addEventListener('click', function (e) {
        e.preventDefault();
        e.stopPropagation();
        var result = clear(container);
        if (typeof options.onClear === 'function') {
          options.onClear(result, container);
        }
      });
    }
  }

  function bindAll(selector, options) {
    var sel = selector || '[data-admin-media]';
    document.querySelectorAll(sel).forEach(function (el) {
      bind(el, options);
    });
  }

  function wireGaleriaAdd(buttonId, inputId) {
    var btn = document.getElementById(buttonId);
    var input = document.getElementById(inputId);
    if (!btn || !input || btn.dataset.galeriaAddBound === '1') return;
    btn.dataset.galeriaAddBound = '1';
    btn.addEventListener('click', function () {
      input.click();
    });
  }

  global.AdminMediaTile = {
    update: update,
    clear: clear,
    bind: bind,
    bindAll: bindAll,
    resolveUrl: resolveUrl,
    wireGaleriaAdd: wireGaleriaAdd,
  };
})(window);
