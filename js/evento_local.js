(function () {
  'use strict';

  var VISITA_EVENTO_INTERVALO_MS = 5 * 60 * 1000;

  function esc(s) {
    return window.escapeHtml ? window.escapeHtml(String(s ?? '')) : String(s ?? '');
  }

  function formatVisitasLabel(count) {
    var n = Number(count) || 0;
    return n + ' visita' + (n === 1 ? '' : 's');
  }

  function formatVisitasHeroLabel(count) {
    var n = Number(count) || 0;
    return 'Visitado : ' + n + (n === 1 ? ' vez' : ' veces');
  }

  function visitaEventoStorageKey(idEvento) {
    return 'evento_local_visita_' + idEvento;
  }

  function visitaEventoRegistradaReciente(idEvento) {
    try {
      var raw = sessionStorage.getItem(visitaEventoStorageKey(idEvento));
      if (!raw) return false;
      var ts = Number(raw);
      return Number.isFinite(ts) && Date.now() - ts < VISITA_EVENTO_INTERVALO_MS;
    } catch (e) {
      return false;
    }
  }

  function visitaEventoMarcarRegistrada(idEvento) {
    try {
      sessionStorage.setItem(visitaEventoStorageKey(idEvento), String(Date.now()));
    } catch (e) {
      /* ignore */
    }
  }

  function actualizarContadorVisitasEvento(idEvento, visitas) {
    document.querySelectorAll('[data-evento-visits="' + idEvento + '"] .dir-card__visits-count, #evento-detail-views').forEach(function (el) {
      if (el.id === 'evento-detail-views') {
        el.innerHTML = '<i class="fa-regular fa-eye" aria-hidden="true"></i> ' + esc(formatVisitasHeroLabel(visitas));
      } else {
        el.textContent = formatVisitasLabel(visitas);
      }
    });
  }

  function registrarVisitaEvento(idEvento) {
    var id = parseInt(String(idEvento), 10);
    if (!id || visitaEventoRegistradaReciente(id)) return Promise.resolve();

    var fd = new FormData();
    fd.append('id_evento', String(id));
    fd.append('csrf_token', window.CSRF_TOKEN || '');

    return fetch('/models/evento_local_visita_registrar.php', {
      method: 'POST',
      body: fd,
      credentials: 'same-origin',
    })
      .then(function (r) { return r.json(); })
      .then(function (json) {
        if (!json.ok || typeof json.visitas === 'undefined') return;
        visitaEventoMarcarRegistrada(id);
        actualizarContadorVisitasEvento(id, json.visitas);
      })
      .catch(function () { /* silencioso */ });
  }

  function initEventoDetalleMap() {
    var el = document.getElementById('evt-detail-map');
    if (!el || !window.google || !google.maps) return;

    var lat = parseFloat(el.getAttribute('data-lat') || '');
    var lng = parseFloat(el.getAttribute('data-lng') || '');
    if (!Number.isFinite(lat) || !Number.isFinite(lng)) return;

    var map = new google.maps.Map(el, {
      center: { lat: lat, lng: lng },
      zoom: 16,
      mapTypeControl: false,
      streetViewControl: false,
    });

    new google.maps.Marker({
      position: { lat: lat, lng: lng },
      map: map,
    });

    setTimeout(function () {
      google.maps.event.trigger(map, 'resize');
      map.setCenter({ lat: lat, lng: lng });
    }, 200);
  }

  window.initEventoLocalDetalleMap = function () {
    initEventoDetalleMap();
  };

  function renderEventoComentarios(items) {
    var list = document.getElementById('evt-comments-list');
    if (!list) return;
    if (!items || !items.length) {
      list.innerHTML = '<p class="evt-comments__empty">Sé el primero en comentar.</p>';
      return;
    }
    list.innerHTML = items.map(function (c) {
      return '<article class="evt-comments__item">' +
        '<strong>' + esc(c.autor || 'Usuario') + '</strong> ' +
        '<span class="evt-comments__time">' + esc(c.fecha_label || '') + '</span>' +
        '<p>' + esc(c.comentario || '') + '</p>' +
        '</article>';
    }).join('');
  }

  function loadEventoComentarios(idEvento) {
    var list = document.getElementById('evt-comments-list');
    if (!list) return;
    fetch('/models/evento_local_comentario_listar.php?id_evento=' + encodeURIComponent(String(idEvento)), {
      credentials: 'same-origin',
    })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (!d.ok) {
          list.innerHTML = '<p class="evt-comments__empty">No se pudieron cargar los comentarios.</p>';
          return;
        }
        renderEventoComentarios(d.items || []);
      })
      .catch(function () {
        list.innerHTML = '<p class="evt-comments__empty">No se pudieron cargar los comentarios.</p>';
      });
  }

  function bindEventoComentarios(box) {
    var idEvento = parseInt(box.getAttribute('data-id-evento') || '0', 10);
    if (!idEvento) return;
    loadEventoComentarios(idEvento);

    var form = document.getElementById('evt-comments-form');
    if (!form) return;
    form.addEventListener('submit', function (ev) {
      ev.preventDefault();
      var input = document.getElementById('evt-comentario');
      var text = input ? String(input.value || '').trim() : '';
      if (!text) return;
      var btn = form.querySelector('button[type="submit"]');
      if (btn) btn.disabled = true;
      var fd = new FormData();
      fd.append('csrf_token', window.CSRF_TOKEN || '');
      fd.append('id_evento', String(idEvento));
      fd.append('comentario', text);
      fetch('/models/evento_local_comentario_guardar.php', {
        method: 'POST',
        body: fd,
        credentials: 'same-origin',
      })
        .then(function (r) { return r.json().then(function (d) { return { status: r.status, data: d }; }); })
        .then(function (res) {
          if (btn) btn.disabled = false;
          if (!res.data || !res.data.ok) {
            alert((res.data && (res.data.error || res.data.msg)) || 'No se pudo publicar el comentario.');
            if (res.status === 401) {
              var loginUrl = box.getAttribute('data-login-url') || '/login';
              window.location.href = loginUrl;
            }
            return;
          }
          if (input) input.value = '';
          loadEventoComentarios(idEvento);
        })
        .catch(function () {
          if (btn) btn.disabled = false;
          alert('No se pudo publicar el comentario.');
        });
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    var root = document.getElementById('evento-detail-root');
    if (root) {
      var idEvento = parseInt(root.getAttribute('data-id-evento') || '0', 10);
      if (idEvento > 0) {
        registrarVisitaEvento(idEvento);
      }
    }

    var comments = document.getElementById('evt-comments');
    if (comments) {
      bindEventoComentarios(comments);
    }

    if (window.google && window.google.maps) {
      initEventoDetalleMap();
    }
  });
})();
