/**
 * PWA: service worker, banner instalar, splash standalone, métricas.
 * Basado en Elonperu/js/pwa.js
 * Android/Chrome: beforeinstallprompt + botón Instalar.
 * iOS/Safari: guía «Añadir a pantalla de inicio» (sin beforeinstallprompt).
 */
(function () {
  'use strict';

  if (location.pathname.startsWith('/admin')) return;

  var deferredPrompt = null;
  var banner = null;
  var btnInstall = null;
  var btnDismiss = null;
  var iosMode = false;
  var DISMISS_KEY = 'pwa_install_dismissed_v1';
  var DISMISS_DAYS = 1;
  var DISMISS_INSTALLED = 'installed';
  var REPORTED_KEY = 'pwa_install_reported';
  var DEVICE_KEY = 'pwa_device_id';

  function qs(id) {
    return document.getElementById(id);
  }

  function detectPlataforma() {
    var ua = navigator.userAgent || '';
    if (/Android/i.test(ua)) return 'android';
    if (/iPad|iPhone|iPod/i.test(ua) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1)) {
      return 'ios';
    }
    if (/Windows/i.test(ua)) return 'windows';
    if (/Macintosh|Mac OS/i.test(ua)) return 'mac';
    if (/Linux/i.test(ua)) return 'linux';
    return 'otro';
  }

  function isIosDevice() {
    return detectPlataforma() === 'ios';
  }

  function detectNavegador() {
    var ua = navigator.userAgent || '';
    if (/Edg\//i.test(ua)) return 'Edge';
    if (/OPR\/|Opera/i.test(ua)) return 'Opera';
    if (/Firefox\//i.test(ua)) return 'Firefox';
    if (/SamsungBrowser/i.test(ua)) return 'Samsung Internet';
    if (/CriOS/i.test(ua)) return 'Chrome';
    if (/FxiOS/i.test(ua)) return 'Firefox';
    if (/Chrome\//i.test(ua) && !/Edg\//i.test(ua)) return 'Chrome';
    if (/Safari\//i.test(ua)) return 'Safari';
    return 'Otro';
  }

  function getDeviceId() {
    try {
      var existing = localStorage.getItem(DEVICE_KEY);
      if (existing && existing.length >= 8 && existing.length <= 128) {
        return existing;
      }
      var id = '';
      if (window.crypto && typeof window.crypto.randomUUID === 'function') {
        id = window.crypto.randomUUID();
      } else {
        id = 'pwa-' + Date.now().toString(36) + '-' + Math.random().toString(36).slice(2, 12);
      }
      localStorage.setItem(DEVICE_KEY, id);
      return id;
    } catch (e) {
      return 'pwa-fallback-' + (navigator.userAgent || 'ua').slice(0, 64);
    }
  }

  function installAlreadyReported() {
    try {
      return localStorage.getItem(REPORTED_KEY) === '1';
    } catch (e) {
      return false;
    }
  }

  function markInstallReported() {
    try {
      localStorage.setItem(REPORTED_KEY, '1');
    } catch (e) { /* ignore */ }
  }

  function registrarInstalacionPwa(origen) {
    if (installAlreadyReported()) return Promise.resolve();
    if (!window.CSRF_TOKEN) return Promise.resolve();

    var fd = new FormData();
    fd.append('device_id', getDeviceId());
    fd.append('origen', origen);
    fd.append('plataforma', detectPlataforma());
    fd.append('navegador', detectNavegador());
    fd.append('csrf_token', window.CSRF_TOKEN);

    return fetch('/models/pwa_instalacion_registrar.php', {
      method: 'POST',
      body: fd,
      credentials: 'same-origin',
    })
      .then(function (res) { return res.json(); })
      .then(function (json) {
        if (json && json.ok) markInstallReported();
      })
      .catch(function () { /* ignore */ });
  }

  function registrarAperturaPwa() {
    if (!window.CSRF_TOKEN) return Promise.resolve();

    var fd = new FormData();
    fd.append('device_id', getDeviceId());
    fd.append('plataforma', detectPlataforma());
    fd.append('navegador', detectNavegador());
    fd.append('csrf_token', window.CSRF_TOKEN);

    return fetch('/models/pwa_apertura_registrar.php', {
      method: 'POST',
      body: fd,
      credentials: 'same-origin',
    }).catch(function () { /* ignore */ });
  }

  function dismissBannerPermanently() {
    try {
      localStorage.setItem(DISMISS_KEY, DISMISS_INSTALLED);
    } catch (e) { /* ignore */ }
  }

  function dismissBannerTemporarily() {
    try {
      localStorage.setItem(DISMISS_KEY, String(Date.now()));
    } catch (e) { /* ignore */ }
  }

  function isStandaloneApp() {
    return window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
  }

  /** Tras desinstalar la PWA, el banner debe poder volver a mostrarse. */
  function clearInstallDismissIfUninstalled() {
    if (isStandaloneApp()) return;
    try {
      var raw = localStorage.getItem(DISMISS_KEY);
      if (raw === DISMISS_INSTALLED || raw === '1') {
        localStorage.removeItem(DISMISS_KEY);
      }
    } catch (e) { /* ignore */ }
  }

  function isBannerDismissed() {
    clearInstallDismissIfUninstalled();
    try {
      var raw = localStorage.getItem(DISMISS_KEY);
      if (!raw) return false;
      if (raw === DISMISS_INSTALLED || raw === '1') return true;
      var ts = Number(raw);
      if (!Number.isFinite(ts)) return false;
      return Date.now() - ts < DISMISS_DAYS * 24 * 60 * 60 * 1000;
    } catch (e) {
      return false;
    }
  }

  function showBanner() {
    if (!banner) return;
    if (isBannerDismissed()) return;
    if (isStandaloneApp()) return;
    banner.classList.add('is-visible');
    banner.setAttribute('aria-hidden', 'false');
  }

  function hideBanner() {
    if (!banner) return;
    banner.classList.remove('is-visible');
    banner.setAttribute('aria-hidden', 'true');
  }

  function applyIosBannerUi() {
    iosMode = true;
    if (banner) banner.classList.add('is-ios');
    var text = qs('pwa-install-text');
    var steps = qs('pwa-ios-steps');
    if (text) {
      text.textContent = 'En iPhone/iPad: añádela a la pantalla de inicio desde Safari.';
    }
    if (btnInstall) {
      btnInstall.textContent = 'Cómo instalar';
    }
    if (steps) {
      steps.hidden = true;
    }
  }

  function applyAndroidBannerUi() {
    iosMode = false;
    if (banner) banner.classList.remove('is-ios');
    var text = qs('pwa-install-text');
    var steps = qs('pwa-ios-steps');
    if (text) {
      text.textContent = 'Instala nuestra App en tu dispositivo.';
    }
    if (btnInstall) {
      btnInstall.textContent = 'Instalar';
    }
    if (steps) {
      steps.hidden = true;
    }
  }

  function toggleIosSteps() {
    var steps = qs('pwa-ios-steps');
    if (!steps) return;
    steps.hidden = !steps.hidden;
    if (btnInstall) {
      btnInstall.textContent = steps.hidden ? 'Cómo instalar' : 'Ocultar pasos';
    }
  }

  function bindUi() {
    banner = qs('pwa-install-banner');
    btnInstall = qs('pwa-install-btn');
    btnDismiss = qs('pwa-install-dismiss');

    if (btnInstall && !btnInstall.dataset.pwaBound) {
      btnInstall.dataset.pwaBound = '1';
      btnInstall.addEventListener('click', function () {
        if (iosMode) {
          toggleIosSteps();
          return;
        }
        if (!deferredPrompt) return;
        var promptEvent = deferredPrompt;
        deferredPrompt = null;
        try {
          var maybePromise = promptEvent.prompt();
          if (maybePromise && typeof maybePromise.then === 'function') {
            maybePromise.then(function (choice) {
              hideBanner();
              if (choice && choice.outcome === 'accepted') {
                dismissBannerPermanently();
              }
            }).catch(function () {
              deferredPrompt = promptEvent;
            });
          } else if (promptEvent.userChoice) {
            promptEvent.userChoice.then(function (choice) {
              hideBanner();
              if (choice.outcome === 'accepted') {
                dismissBannerPermanently();
              }
            });
          }
        } catch (e) {
          deferredPrompt = promptEvent;
        }
      });
    }

    if (btnDismiss && !btnDismiss.dataset.pwaBound) {
      btnDismiss.dataset.pwaBound = '1';
      btnDismiss.addEventListener('click', function () {
        dismissBannerTemporarily();
        hideBanner();
      });
    }
  }

  function maybeShowIosGuide() {
    if (!isIosDevice()) return;
    if (isStandaloneApp()) return;
    if (isBannerDismissed()) return;
    bindUi();
    applyIosBannerUi();
    window.setTimeout(showBanner, 1200);
  }

  window.addEventListener('beforeinstallprompt', function (e) {
    e.preventDefault();
    deferredPrompt = e;
    bindUi();
    applyAndroidBannerUi();
    showBanner();
  });

  window.addEventListener('appinstalled', function () {
    deferredPrompt = null;
    hideBanner();
    dismissBannerPermanently();
    registrarInstalacionPwa('appinstalled');
  });

  if ('serviceWorker' in navigator) {
    window.addEventListener('load', function () {
      navigator.serviceWorker
        .register('/sw.js', { scope: '/' })
        .catch(function () { /* opcional en local sin HTTPS */ });
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    bindUi();
    maybeShowIosGuide();
  });

  var SPLASH_SESSION_KEY = 'pwa_splash_shown_v1';

  function splashAlreadyShown() {
    try {
      return sessionStorage.getItem(SPLASH_SESSION_KEY) === '1';
    } catch (e) {
      return true;
    }
  }

  function removeSplashElement(splash) {
    if (!splash) return;
    document.documentElement.classList.remove('pwa-splash-active');
    if (splash.parentNode) splash.parentNode.removeChild(splash);
  }

  function initSplashScreen() {
    var splash = qs('pwa-splash-screen');
    if (!splash) return;

    if (!isStandaloneApp()) {
      removeSplashElement(splash);
      return;
    }

    if (splashAlreadyShown() && !splash.classList.contains('is-active')) {
      removeSplashElement(splash);
      return;
    }

    if (!splash.classList.contains('is-active')) {
      document.documentElement.classList.add('pwa-splash-active');
      splash.classList.add('is-active');
      splash.setAttribute('aria-hidden', 'false');
    }

    registrarInstalacionPwa('standalone');
    registrarAperturaPwa();

    function hideSplash() {
      try {
        sessionStorage.setItem(SPLASH_SESSION_KEY, '1');
      } catch (e) {}
      splash.classList.add('is-hiding');
      splash.setAttribute('aria-hidden', 'true');
      document.documentElement.classList.remove('pwa-splash-active');
      window.setTimeout(function () {
        removeSplashElement(splash);
      }, 400);
    }

    function scheduleHide() {
      var img = splash.querySelector('img');
      if (img && !img.complete) {
        img.addEventListener('load', function () {
          window.setTimeout(hideSplash, 500);
        });
        img.addEventListener('error', hideSplash);
        window.setTimeout(hideSplash, 2500);
        return;
      }
      window.setTimeout(hideSplash, 500);
    }

    if (document.readyState === 'complete') {
      scheduleHide();
    } else {
      window.addEventListener('load', scheduleHide);
    }
  }

  initSplashScreen();
})();
