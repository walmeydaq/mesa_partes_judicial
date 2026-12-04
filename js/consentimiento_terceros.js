/**
 * Preferencias de cookies / terceros (mapas CDN).
 * Necesarias siempre. Mapas: cargan por defecto (aviso); «Solo necesarias» los bloquea.
 */
(function () {
  'use strict';

  var COOKIE = 'chincha_consent';
  var STORAGE = 'chincha_consent';
  var MAX_AGE = 60 * 60 * 24 * 180; // 180 días
  var HOST_SELECTORS = [
    '[data-chincha-map-host]',
    '#directorio-map',
    '#guia-map',
    '#guia-lugar-mapa',
    '#guia-lugar-mapa-inicio',
    '#eventos-map',
    '#evt-detail-map',
    '#alertas-map',
    '#alerta-detail-map',
    '#mapa-tiendas',
    '.directorio-map',
    '.afiliado-map',
    '.guia-360-wrap'
  ].join(',');

  var mapsLoading = false;
  var mapsLibraries = {};
  var mapsWaiters = [];
  var mapsHistory = [];
  var leafletLoading = false;
  var leafletWaiters = [];
  /** Permite mapas en la visita actual hasta que elijan «Solo necesarias». */
  var sessionAllowMaps = true;

  function rememberMapsConfig(item) {
    if (!item || typeof item !== 'object') return;
    mapsHistory.push(item);
    window.__chinchaMapsLast = item;
    if (item.key) {
      window.GOOGLE_MAPS_KEY = item.key;
    }
  }

  function configsToLoad(queue) {
    var list = (queue && queue.length) ? queue.slice() : [];
    if (!list.length && mapsHistory.length) {
      list = mapsHistory.slice();
    }
    if (!list.length && window.__chinchaMapsLast) {
      list = [window.__chinchaMapsLast];
    }
    if (!list.length && (window.GOOGLE_MAPS_KEY || '')) {
      list = [{ key: window.GOOGLE_MAPS_KEY, callback: '', libraries: '' }];
    }
    return list;
  }

  function readCookie(name) {
    var parts = (';cookie || '').split(';');
    for (var i = 0; i < parts.length; i++) {
      var p = parts[i].trim();
      if (p.indexOf(name + '=') === 0) {
        return decodeURIComponent(p.slice(name.length + 1));
      }
    }
    return '';
  }

  function writeCookie(name, value, maxAge) {
    document.cookie = name + '=' + encodeURIComponent(value)
      + '; path=/; max-age=' + maxAge + '; SameSite=Lax';
  }

  function getChoice() {
    var fromStore = '';
    try {
      fromStore = localStorage.getItem(STORAGE) || '';
    } catch (e) { /* ignore */ }
    var raw = fromStore || readCookie(COOKIE) || '';
    if (raw === 'terceros' || raw === 'necessary') return raw;
    return '';
  }

  function setChoice(value) {
    if (value !== 'terceros' && value !== 'necessary') return;
    try {
      localStorage.setItem(STORAGE, value);
    } catch (e) { /* ignore */ }
    writeCookie(COOKIE, value, MAX_AGE);
    document.documentElement.setAttribute('data-chincha-consent', value);
    try {
      window.dispatchEvent(new CustomEvent('chincha:consent', { detail: { choice: value } }));
    } catch (e2) { /* ignore */ }
  }

  function allowsTerceros() {
    var choice = getChoice();
    if (choice === 'necessary') return false;
    if (choice === 'terceros') return true;
    return sessionAllowMaps;
  }

  function hasChoice() {
    return getChoice() !== '';
  }

  function runGlobalCallback(name) {
    if (!name || typeof name !== 'string') return;
    var fn = window[name];
    if (typeof fn === 'function') {
      try { fn(); } catch (e) { console.error('ChinchaMaps callback', name, e); }
    }
  }

  function ensurePlaceholders() {
    if (allowsTerceros()) {
      removePlaceholders();
      return;
    }
    var nodes = document.querySelectorAll(HOST_SELECTORS);
    for (var i = 0; i < nodes.length; i++) {
      var el = nodes[i];
      if (!el || el.getAttribute('data-chincha-map-gated') === '1') continue;
      if (el.querySelector('.chincha-map-consent')) continue;
      el.setAttribute('data-chincha-map-gated', '1');
      var parent = el.parentElement;
      if (parent && getComputedStyle(parent).position === 'static') {
        parent.style.position = 'relative';
      }
      if (getComputedStyle(el).position === 'static') {
        el.style.position = 'relative';
      }
      var overlay = document.createElement('div');
      overlay.className = 'chincha-map-consent';
      overlay.setAttribute('role', 'region');
      overlay.setAttribute('aria-label', 'Mapa pendiente de activación');
      overlay.innerHTML = '<div class="chincha-map-consent__box">'
        + '<p class="chincha-map-consent__title">Mapa desactivado</p>'
        + '<p class="chincha-map-consent__text">Para ver el mapa se cargan servicios de terceros (p. ej. Google Maps u OpenStreetMap).</p>'
        + '<button type="button" class="chincha-map-consent__btn" data-chincha-enable-maps>Activar mapa</button>'
        + '</div>';
      el.appendChild(overlay);
    }
  }

  function removePlaceholders() {
    var overlays = document.querySelectorAll('.chincha-map-consent');
    for (var i = 0; i < overlays.length; i++) {
      overlays[i].remove();
    }
    var gated = document.querySelectorAll('[data-chincha-map-gated]');
    for (var j = 0; j < gated.length; j++) {
      gated[j].removeAttribute('data-chincha-map-gated');
    }
  }

  function buildMapsUrl(key, libraries) {
    var url = 'https://maps.googleapis.com/maps/api/js?key=' + encodeURIComponent(key)
      + '&callback=chinchaMapsBoot';
    if (libraries) {
      url += '&libraries=' + encodeURIComponent(libraries);
    }
    return url;
  }

  function unionLibraries(existing, next) {
    var set = {};
    String(existing || '').split(',').concat(String(next || '').split(',')).forEach(function (lib) {
      lib = String(lib || '').trim();
      if (lib) set[lib] = true;
    });
    return Object.keys(set).join(',');
  }

  function flushMapsWaiters(err) {
    var list = mapsWaiters.slice();
    mapsWaiters = [];
    list.forEach(function (item) {
      if (err) {
        if (item.reject) item.reject(err);
      } else if (item.resolve) {
        item.resolve();
      }
      runGlobalCallback(item.callback);
    });
  }

  window.chinchaMapsBoot = function () {
    mapsLoading = false;
    flushMapsWaiters(null);
    try {
      window.dispatchEvent(new Event('chincha:maps-ready'));
    } catch (e) { /* ignore */ }
  };

  function loadGoogleMaps(opts) {
    opts = opts || {};
    return new Promise(function (resolve, reject) {
      if (!allowsTerceros()) {
        ensurePlaceholders();
        reject(new Error('consent_required'));
        return;
      }
      var key = opts.key || window.GOOGLE_MAPS_KEY || '';
      if (!key) {
        console.warn('ChinchaMaps: falta API key de Google Maps');
        reject(new Error('Google Maps no configurado'));
        return;
      }
      window.GOOGLE_MAPS_KEY = key;

      if (window.google && window.google.maps) {
        runGlobalCallback(opts.callback);
        resolve();
        return;
      }

      mapsWaiters.push({ callback: opts.callback || '', resolve: resolve, reject: reject });
      mapsLibraries.needed = unionLibraries(mapsLibraries.needed, opts.libraries || '');

      var existing = document.getElementById('chincha-google-maps-script');
      if (existing && (window.google && window.google.maps)) {
        return;
      }
      if (existing && !mapsLoading && !(window.google && window.google.maps)) {
        // Script en DOM pero API aún no lista: esperar callback global.
        return;
      }
      if (mapsLoading) {
        return;
      }
      mapsLoading = true;
      var script = document.createElement('script');
      script.id = 'chincha-google-maps-script';
      script.async = true;
      script.defer = true;
      script.src = buildMapsUrl(key, mapsLibraries.needed || '');
      script.onerror = function () {
        mapsLoading = false;
        var dead = document.getElementById('chincha-google-maps-script');
        if (dead) dead.remove();
        flushMapsWaiters(new Error('Error al cargar Google Maps'));
      };
      document.head.appendChild(script);
    });
  }

  function loadLeaflet() {
    return new Promise(function (resolve, reject) {
      if (!allowsTerceros()) {
        ensurePlaceholders();
        reject(new Error('consent_required'));
        return;
      }
      if (window.L) {
        resolve();
        return;
      }
      leafletWaiters.push({ resolve: resolve, reject: reject });
      if (leafletLoading || document.getElementById('chincha-leaflet-js')) {
        return;
      }
      leafletLoading = true;
      if (!document.getElementById('chincha-leaflet-css')) {
        var link = document.createElement('link');
        link.id = 'chincha-leaflet-css';
        link.rel = 'stylesheet';
        link.href = 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css';
        link.crossOrigin = 'anonymous';
        link.referrerPolicy = 'no-referrer';
        document.head.appendChild(link);
      }
      var script = document.createElement('script');
      script.id = 'chincha-leaflet-js';
      script.src = 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js';
      script.crossOrigin = 'anonymous';
      script.referrerPolicy = 'no-referrer';
      script.onload = function () {
        leafletLoading = false;
        var list = leafletWaiters.slice();
        leafletWaiters = [];
        list.forEach(function (w) { w.resolve(); });
      };
      script.onerror = function () {
        leafletLoading = false;
        var list = leafletWaiters.slice();
        leafletWaiters = [];
        list.forEach(function (w) { w.reject(new Error('Error al cargar Leaflet')); });
      };
      document.head.appendChild(script);
    });
  }

  function flush() {
    var queue = window.__chinchaMapsQueue || [];
    window.__chinchaMapsQueue = [];
    queue.forEach(rememberMapsConfig);

    if (!allowsTerceros()) {
      window.__chinchaMapsQueue = configsToLoad(queue);
      ensurePlaceholders();
      return;
    }
    removePlaceholders();

    var toLoad = configsToLoad(queue);
    if (!toLoad.length) {
      // Sin config de página: al menos dispara eventos por si el mapa ya está.
      if (window.google && window.google.maps) {
        try { window.dispatchEvent(new Event('chincha:maps-ready')); } catch (e) { /* ignore */ }
      }
      return;
    }

    // Una sola carga de API; callbacks se ejecutan al boot.
    var merged = {
      key: '',
      libraries: '',
      callbacks: []
    };
    toLoad.forEach(function (item) {
      item = item || {};
      if (item.key) merged.key = item.key;
      merged.libraries = unionLibraries(merged.libraries, item.libraries || '');
      if (item.callback) merged.callbacks.push(item.callback);
    });

    loadGoogleMaps({
      key: merged.key,
      libraries: merged.libraries,
      callback: ''
    }).then(function () {
      merged.callbacks.forEach(runGlobalCallback);
      try { window.dispatchEvent(new Event('chincha:maps-ready')); } catch (e2) { /* ignore */ }
    }).catch(function (err) {
      if (err && err.message !== 'consent_required') {
        console.warn('ChinchaMaps:', err && err.message ? err.message : err);
      }
    });
  }

  function enableTercerosAndLoad() {
    sessionAllowMaps = true;
    setChoice('terceros');
    hideBanner();
    removePlaceholders();

    if (window.google && window.google.maps) {
      flush();
      try { window.dispatchEvent(new Event('chincha:maps-enabled')); } catch (e) { /* ignore */ }
      return;
    }

    // Preferir recarga: PHP emitirá el <script> de Maps con cookie «terceros».
    if (!document.getElementById('chincha-google-maps-script')) {
      window.location.reload();
      return;
    }

    if ((!window.__chinchaMapsQueue || !window.__chinchaMapsQueue.length) && mapsHistory.length) {
      window.__chinchaMapsQueue = mapsHistory.slice();
    } else if ((!window.__chinchaMapsQueue || !window.__chinchaMapsQueue.length) && window.__chinchaMapsLast) {
      window.__chinchaMapsQueue = [window.__chinchaMapsLast];
    }
    flush();
    try {
      window.dispatchEvent(new Event('chincha:maps-enabled'));
    } catch (e2) { /* ignore */ }
  }

  function chooseNecessary() {
    sessionAllowMaps = false;
    setChoice('necessary');
    hideBanner();
    ensurePlaceholders();
    // Si Maps ya estaba en página, recargar para cortar el tercero.
    if (window.google && window.google.maps) {
      window.location.reload();
    }
  }

  function chooseTerceros() {
    enableTercerosAndLoad();
  }

  var bannerEl = null;

  function hideBanner() {
    if (bannerEl) {
      bannerEl.classList.remove('is-visible');
      bannerEl.setAttribute('aria-hidden', 'true');
    }
  }

  function showBanner() {
    if (!bannerEl) buildBanner();
    if (!bannerEl) return;
    bannerEl.classList.add('is-visible');
    bannerEl.setAttribute('aria-hidden', 'false');
  }

  function buildBanner() {
    bannerEl = document.getElementById('chincha-consent-banner');
    if (bannerEl) return;
    var el = document.createElement('aside');
    el.id = 'chincha-consent-banner';
    el.className = 'chincha-consent-banner';
    el.setAttribute('role', 'dialog');
    el.setAttribute('aria-labelledby', 'chincha-consent-title');
    el.setAttribute('aria-hidden', 'true');
    el.innerHTML = ''
      + '<div class="chincha-consent-banner__body">'
      + '<p class="chincha-consent-banner__title" id="chincha-consent-title">Cookies y mapas</p>'
      + '<p class="chincha-consent-banner__text">Usamos cookies necesarias para la sesión y el carrito. Los mapas cargan servicios de terceros (p. ej. Google Maps). '
      + '<a href="/privacidad#sec-4">Más información</a>.</p>'
      + '</div>'
      + '<div class="chincha-consent-banner__actions">'
      + '<button type="button" class="chincha-consent-banner__btn chincha-consent-banner__btn--ghost" data-consent="necessary">Solo necesarias</button>'
      + '<button type="button" class="chincha-consent-banner__btn chincha-consent-banner__btn--primary" data-consent="terceros">Entendido</button>'
      + '</div>';
    if (document.body) {
      document.body.appendChild(el);
    }
    bannerEl = el;
  }

  function openPreferences() {
    showBanner();
  }

  function onDocClick(ev) {
    var t = ev.target;
    if (t && t.nodeType === 3) t = t.parentElement;
    if (!t || typeof t.closest !== 'function') return;

    var enableBtn = t.closest('[data-chincha-enable-maps]');
    if (enableBtn) {
      ev.preventDefault();
      enableTercerosAndLoad();
      return;
    }
    var pref = t.closest('[data-chincha-consent-open]');
    if (pref) {
      ev.preventDefault();
      openPreferences();
      return;
    }
    var banner = bannerEl || document.getElementById('chincha-consent-banner');
    if (!banner) return;
    bannerEl = banner;
    var btn = t.closest('[data-consent]');
    if (!btn || !banner.contains(btn)) return;
    ev.preventDefault();
    var choice = btn.getAttribute('data-consent');
    if (choice === 'necessary') chooseNecessary();
    if (choice === 'terceros') chooseTerceros();
  }

  function bindBannerButtons() {
    var banner = bannerEl || document.getElementById('chincha-consent-banner');
    if (!banner) return;
    bannerEl = banner;
    var buttons = banner.querySelectorAll('[data-consent]');
    for (var i = 0; i < buttons.length; i++) {
      (function (btn) {
        if (btn.getAttribute('data-chincha-bound') === '1') return;
        btn.setAttribute('data-chincha-bound', '1');
        btn.addEventListener('click', function (ev) {
          ev.preventDefault();
          ev.stopPropagation();
          var choice = btn.getAttribute('data-consent');
          if (choice === 'necessary') chooseNecessary();
          if (choice === 'terceros') chooseTerceros();
        });
      })(buttons[i]);
    }
  }

  function init() {
    bannerEl = document.getElementById('chincha-consent-banner');
    // Recuperar config encolada antes de cargar este script
    if (window.__chinchaMapsLast) {
      rememberMapsConfig(window.__chinchaMapsLast);
    }
    (window.__chinchaMapsQueue || []).forEach(rememberMapsConfig);

    var choice = getChoice();
    if (choice) {
      document.documentElement.setAttribute('data-chincha-consent', choice);
      if (choice === 'necessary') sessionAllowMaps = false;
      try {
        writeCookie(COOKIE, choice, MAX_AGE);
      } catch (e) { /* ignore */ }
    }
    bindBannerButtons();
    document.addEventListener('click', onDocClick);

    if (!hasChoice()) {
      showBanner();
      sessionAllowMaps = true;
      flush();
    } else if (allowsTerceros()) {
      hideBanner();
      flush();
    } else {
      hideBanner();
      ensurePlaceholders();
      flush();
    }

    if (location.hash === '#preferencias-cookies') {
      openPreferences();
    }
    window.addEventListener('hashchange', function () {
      if (location.hash === '#preferencias-cookies') openPreferences();
    });
  }

  window.ChinchaConsent = {
    getChoice: getChoice,
    hasChoice: hasChoice,
    allowsTerceros: allowsTerceros,
    setNecessary: chooseNecessary,
    setTerceros: chooseTerceros,
    openPreferences: openPreferences
  };

  window.ChinchaMaps = {
    load: loadGoogleMaps,
    loadLeaflet: loadLeaflet,
    flush: flush,
    ensurePlaceholders: ensurePlaceholders
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
