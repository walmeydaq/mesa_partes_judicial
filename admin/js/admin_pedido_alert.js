/* ============================================================
 * admin_pedido_alert.js — Palpito, sonido, notificación y título
 * ============================================================ */
(function (global) {
  'use strict';

  var STORAGE_KEY = 'admin_pedido_alert_sound';
  var NOTIFY_STORAGE_KEY = 'admin_pedido_alert_notify';
  var enabled = global.localStorage.getItem(STORAGE_KEY) !== '0';
  var notifyEnabled = global.localStorage.getItem(NOTIFY_STORAGE_KEY) !== '0';
  var unlocked = false;
  var primed = false;
  var audioCtx = null;
  var lastCounts = Object.create(null);
  var lastBeepAt = 0;
  var lastNotifyAt = 0;
  var basePageTitle = '';
  var titleBlinkTimer = null;
  var titleBlinkState = false;
  var titleBlinkCount = 0;
  var titleBlinkPrefix = '(!) ';
  var watcherOptions = null;
  var activeTabsList = [];
  var extraAlertState = { titleCount: 0, tabs: [] };

  function unlockAudio() {
    if (unlocked) return;
    try {
      var Ctx = global.AudioContext || global.webkitAudioContext;
      if (!Ctx) return;
      audioCtx = new Ctx();
      unlocked = true;
    } catch (e) {
      /* noop */
    }
  }

  function notificationsSupported() {
    return 'Notification' in global;
  }

  function requestNotificationPermission() {
    if (!notificationsSupported()) return;
    if (Notification.permission === 'granted') return;
    if (Notification.permission === 'denied') return;
    Notification.requestPermission().then(function (perm) {
      updateNotifyToggleUi();
      if (perm === 'granted') {
        notifyEnabled = true;
        global.localStorage.setItem(NOTIFY_STORAGE_KEY, '1');
        updateNotifyToggleUi();
      }
    }).catch(function () { /* noop */ });
  }

  function playBeep() {
    if (!enabled || !unlocked) return;
    var now = Date.now();
    if (now - lastBeepAt < 450) return;
    lastBeepAt = now;
    try {
      if (!audioCtx) unlockAudio();
      if (!audioCtx) return;
      var ctx = audioCtx;
      if (ctx.state === 'suspended') {
        ctx.resume();
      }
      var t0 = ctx.currentTime;
      var osc = ctx.createOscillator();
      var gain = ctx.createGain();
      osc.type = 'sine';
      osc.frequency.setValueAtTime(920, t0);
      osc.frequency.exponentialRampToValueAtTime(680, t0 + 0.1);
      gain.gain.setValueAtTime(0.0001, t0);
      gain.gain.exponentialRampToValueAtTime(0.22, t0 + 0.02);
      gain.gain.exponentialRampToValueAtTime(0.0001, t0 + 0.32);
      osc.connect(gain);
      gain.connect(ctx.destination);
      osc.start(t0);
      osc.stop(t0 + 0.34);
    } catch (e) {
      /* noop */
    }
  }

  function showBrowserNotification(cfg, delta, options) {
    if (!notifyEnabled || !notificationsSupported()) return;
    if (Notification.permission !== 'granted') return;
    var now = Date.now();
    if (now - lastNotifyAt < 800) return;
    lastNotifyAt = now;

    var label = (options.notifyLabels && options.notifyLabels[cfg.key]) || cfg.key || 'Revisión';
    var body = delta === 1
      ? '1 nuevo pedido en ' + label + '.'
      : delta + ' nuevos pedidos en ' + label + '.';
    var title = options.notifyTitle || 'Revisión de pagos';

    try {
      var notif = new Notification(title, {
        body: body,
        icon: options.notifyIcon || '/img/logo.png',
        tag: 'admin_ped_alert_' + (cfg.key || 'default'),
        renotify: true,
      });
      notif.onclick = function () {
        try {
          global.focus();
          if (options.onNotifyClick) {
            options.onNotifyClick(cfg);
          }
        } catch (e) { /* noop */ }
        notif.close();
      };
      global.setTimeout(function () { notif.close(); }, 12000);
    } catch (e) {
      /* noop */
    }
  }

  function stopTitleBlink() {
    if (titleBlinkTimer) {
      global.clearInterval(titleBlinkTimer);
      titleBlinkTimer = null;
    }
    titleBlinkState = false;
    if (basePageTitle) {
      global.document.title = basePageTitle;
    }
  }

  function startTitleBlink(pendingCount, options) {
    if (titleBlinkTimer || pendingCount <= 0) return;
    if (!basePageTitle) {
      basePageTitle = options.pageTitle || global.document.title;
    }
    titleBlinkCount = pendingCount;
    var suffix = options.titleBlinkSuffix || 'por revisar';
    var alertPrefix = titleBlinkPrefix + titleBlinkCount + ' ' + suffix;
    titleBlinkTimer = global.setInterval(function () {
      titleBlinkState = !titleBlinkState;
      global.document.title = titleBlinkState
        ? alertPrefix + ' — ' + basePageTitle
        : basePageTitle;
    }, 1000);
  }

  function updateTitleBlink(pendingCount, options) {
    if (!options || !options.backgroundAlerts) return;
    if (!basePageTitle) {
      basePageTitle = options.pageTitle || global.document.title;
    }
    var hidden = global.document.hidden || global.document.visibilityState === 'hidden';
    if (!hidden || pendingCount <= 0) {
      stopTitleBlink();
      return;
    }
    if (titleBlinkTimer && titleBlinkCount === pendingCount) return;
    stopTitleBlink();
    startTitleBlink(pendingCount, options);
  }

  function trackCount(key, count, cfg, options) {
    if (!key) return count;
    count = Math.max(0, parseInt(String(count), 10) || 0);
    if (!primed) {
      lastCounts[key] = count;
      return count;
    }
    var prev = lastCounts[key];
    if (prev === undefined) prev = count;
    lastCounts[key] = count;
    if (count > prev) {
      playBeep();
      if (options && options.backgroundAlerts && cfg) {
        showBrowserNotification(cfg, count - prev, options);
      }
    }
    return count;
  }

  function primeCounts() {
    primed = true;
  }

  function setExtraAlerts(state) {
    extraAlertState = state || { titleCount: 0, tabs: [] };
    if (activeTabsList.length && watcherOptions) {
      syncPulseTabs(activeTabsList, watcherOptions);
    }
  }

  function syncPulseTabs(tabs, options) {
    options = options || watcherOptions || {};
    var pendingForTitle = 0;
    var notifyKeys = options.notifyKeys || [];

    (tabs || []).forEach(function (cfg) {
      var badge = global.document.getElementById(cfg.badge);
      var tab = global.document.getElementById(cfg.tab);
      if (!badge || !tab) return;
      var count = trackCount(cfg.key || cfg.badge, parseInt(String(badge.textContent || '0'), 10) || 0, cfg, options);
      tab.classList.toggle(cfg.cls, count > 0);
      if (notifyKeys.indexOf(cfg.key) >= 0) {
        pendingForTitle += count;
      }
    });

    (extraAlertState.tabs || []).forEach(function (cfg) {
      var tabEl = global.document.getElementById(cfg.tab);
      if (!tabEl || !cfg.cls) return;
      tabEl.classList.toggle(cfg.cls, !!cfg.active);
    });

    pendingForTitle += Math.max(0, parseInt(String(extraAlertState.titleCount || '0'), 10) || 0);

    var blinkOpts = Object.assign({}, options, {
      titleBlinkSuffix: extraAlertState.titleCount > 0 && pendingForTitle === extraAlertState.titleCount
        ? (extraAlertState.titleSuffix || 'atrasados')
        : (options.titleBlinkSuffix || 'por revisar'),
    });
    updateTitleBlink(pendingForTitle, blinkOpts);
  }

  function updateToggleUi(btn) {
    btn = btn || global.document.getElementById('btn-alert-sound');
    if (!btn) return;
    btn.setAttribute('aria-pressed', enabled ? 'true' : 'false');
    btn.classList.toggle('is-off', !enabled);
    btn.title = enabled ? 'Silenciar alertas sonoras' : 'Activar alertas sonoras';
    btn.innerHTML = enabled
      ? '<i class="fas fa-volume-up" aria-hidden="true"></i> Alerta sonora'
      : '<i class="fas fa-volume-mute" aria-hidden="true"></i> Alerta silenciada';
  }

  function updateNotifyToggleUi(btn) {
    btn = btn || global.document.getElementById('btn-alert-notify');
    if (!btn) return;
    var perm = notificationsSupported() ? Notification.permission : 'unsupported';
    var active = notifyEnabled && perm === 'granted';
    btn.setAttribute('aria-pressed', active ? 'true' : 'false');
    btn.classList.toggle('is-off', !active);
    if (!notificationsSupported()) {
      btn.title = 'Notificaciones no soportadas en este navegador';
      btn.innerHTML = '<i class="fas fa-bell-slash" aria-hidden="true"></i> Sin notificaciones';
      btn.disabled = true;
      return;
    }
    btn.disabled = false;
    if (perm === 'denied') {
      btn.title = 'Notificaciones bloqueadas en el navegador';
      btn.innerHTML = '<i class="fas fa-bell-slash" aria-hidden="true"></i> Notif. bloqueadas';
    } else if (active) {
      btn.title = 'Desactivar notificaciones del navegador';
      btn.innerHTML = '<i class="fas fa-bell" aria-hidden="true"></i> Notificaciones';
    } else {
      btn.title = 'Activar notificaciones del navegador';
      btn.innerHTML = '<i class="far fa-bell" aria-hidden="true"></i> Activar notificaciones';
    }
  }

  function setEnabled(on) {
    enabled = !!on;
    global.localStorage.setItem(STORAGE_KEY, enabled ? '1' : '0');
    updateToggleUi();
  }

  function setNotifyEnabled(on) {
    notifyEnabled = !!on;
    global.localStorage.setItem(NOTIFY_STORAGE_KEY, notifyEnabled ? '1' : '0');
    updateNotifyToggleUi();
  }

  function mountToggle(btnId) {
    var id = btnId || 'btn-alert-sound';
    function bind() {
      var btn = global.document.getElementById(id);
      if (!btn) return;
      btn.addEventListener('click', function () {
        unlockAudio();
        setEnabled(!enabled);
      });
      updateToggleUi(btn);
    }
    if (global.document.readyState === 'loading') {
      global.document.addEventListener('DOMContentLoaded', bind);
    } else {
      bind();
    }
  }

  function mountNotifyToggle(btnId) {
    var id = btnId || 'btn-alert-notify';
    function bind() {
      var btn = global.document.getElementById(id);
      if (!btn) return;
      btn.addEventListener('click', function () {
        unlockAudio();
        if (!notificationsSupported()) return;
        if (Notification.permission === 'granted') {
          setNotifyEnabled(!notifyEnabled);
          return;
        }
        if (Notification.permission === 'denied') {
          updateNotifyToggleUi(btn);
          return;
        }
        notifyEnabled = true;
        global.localStorage.setItem(NOTIFY_STORAGE_KEY, '1');
        requestNotificationPermission();
      });
      updateNotifyToggleUi(btn);
    }
    if (global.document.readyState === 'loading') {
      global.document.addEventListener('DOMContentLoaded', bind);
    } else {
      bind();
    }
  }

  function initPulseWatcher(tabs, intervalMs, options) {
    intervalMs = intervalMs || 600;
    activeTabsList = tabs || [];
    watcherOptions = options || null;
    if (options && options.pageTitle) {
      basePageTitle = options.pageTitle;
    } else if (!basePageTitle && global.document.title) {
      basePageTitle = global.document.title;
    }

    function tick() {
      syncPulseTabs(activeTabsList, watcherOptions);
    }

    function boot() {
      tick();
      global.setTimeout(primeCounts, 1500);
      global.setInterval(tick, intervalMs);
      mountToggle('btn-alert-sound');
      if (watcherOptions && watcherOptions.backgroundAlerts) {
        mountNotifyToggle('btn-alert-notify');
      }
      global.document.addEventListener('visibilitychange', tick);
    }

    global.document.addEventListener('click', unlockAudio, { passive: true });
    global.document.addEventListener('keydown', unlockAudio, { passive: true });

    if (global.document.readyState === 'loading') {
      global.document.addEventListener('DOMContentLoaded', boot);
    } else {
      boot();
    }

    return tick;
  }

  global.AdminPedidoAlert = {
    syncPulseTabs: syncPulseTabs,
    trackCount: trackCount,
    primeCounts: primeCounts,
    playBeep: playBeep,
    setEnabled: setEnabled,
    setNotifyEnabled: setNotifyEnabled,
    isEnabled: function () { return enabled; },
    isNotifyEnabled: function () { return notifyEnabled; },
    mountToggle: mountToggle,
    mountNotifyToggle: mountNotifyToggle,
    initPulseWatcher: initPulseWatcher,
    setExtraAlerts: setExtraAlerts,
    unlockAudio: unlockAudio,
    requestNotificationPermission: requestNotificationPermission,
  };
})(window);
