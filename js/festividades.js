(function () {
  'use strict';

  var MESES = [
    'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio',
    'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'
  ];
  var MESES_CORTOS = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];

  function esc(s) {
    return window.escapeHtml ? window.escapeHtml(String(s ?? '')) : String(s ?? '').replace(/[&<>"']/g, function (c) {
      return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
    });
  }

  var init = window.FESTIVIDADES_INIT || {};
  var year = Number(init.year) || new Date().getFullYear();
  var month = Number(init.month) || (new Date().getMonth() + 1);
  var items = Array.isArray(init.items) ? init.items.slice() : [];
  var loadedYear = year;
  var selectedIso = '';
  var today = new Date();
  var todayIso = today.getFullYear() + '-' + String(today.getMonth() + 1).padStart(2, '0') + '-' + String(today.getDate()).padStart(2, '0');

  function itemsOfDay(iso) {
    return items.filter(function (it) { return String(it.fecha_iso || '') === iso; });
  }

  function itemsOfMonth(y, m) {
    return items.filter(function (it) {
      return Number(it.mes) === m;
    }).sort(function (a, b) {
      return Number(a.dia) - Number(b.dia);
    });
  }

  function isoFor(y, m, d) {
    return y + '-' + String(m).padStart(2, '0') + '-' + String(d).padStart(2, '0');
  }

  function renderCalendar() {
    var label = document.getElementById('fest-month-label');
    var grid = document.getElementById('fest-cal-grid');
    if (label) {
      label.textContent = MESES[month - 1] + ' ' + year;
    }
    if (!grid) return;

    var first = new Date(year, month - 1, 1);
    var startWeekday = (first.getDay() + 6) % 7;
    var daysInMonth = new Date(year, month, 0).getDate();
    var prevDays = new Date(year, month - 1, 0).getDate();
    var cells = [];
    var i;
    for (i = 0; i < startWeekday; i++) {
      var pd = prevDays - startWeekday + i + 1;
      cells.push({ other: true, day: pd });
    }
    for (i = 1; i <= daysInMonth; i++) {
      cells.push({ other: false, day: i, iso: isoFor(year, month, i) });
    }
    while (cells.length % 7 !== 0) {
      cells.push({ other: true, day: cells.length - startWeekday - daysInMonth + 1 });
    }

    grid.innerHTML = cells.map(function (cell) {
      if (cell.other) {
        return '<div class="fest-cal__day is-other" aria-hidden="true"><span class="fest-cal__num">' + cell.day + '</span></div>';
      }
      var dayItems = itemsOfDay(cell.iso);
      var cls = 'fest-cal__day';
      if (cell.iso === todayIso) cls += ' is-today';
      if (dayItems.length) cls += ' has-fest';
      if (cell.iso === selectedIso) cls += ' is-selected';
      var dots = '';
      if (dayItems.length) {
        var n = Math.min(dayItems.length, 3);
        dots = '<span class="fest-cal__dots">' + Array(n + 1).join('<span class="fest-cal__dot"></span>') + '</span>';
      }
      var tag = dayItems.length ? 'button' : 'div';
      var extra = dayItems.length
        ? ' type="button" data-iso="' + esc(cell.iso) + '" aria-label="' + esc(cell.day + ' de ' + MESES[month - 1] + ', ' + dayItems.length + ' festividades') + '"'
        : '';
      return '<' + tag + ' class="' + cls + '"' + extra + '><span class="fest-cal__num">' + cell.day + '</span>' + dots + '</' + tag + '>';
    }).join('');
  }

  function renderList() {
    var title = document.getElementById('fest-list-title');
    var box = document.getElementById('fest-list-items');
    if (!box) return;

    var list;
    var heading;
    if (selectedIso) {
      list = itemsOfDay(selectedIso);
      var parts = selectedIso.split('-');
      heading = Number(parts[2]) + ' de ' + MESES[Number(parts[1]) - 1];
    } else {
      list = itemsOfMonth(year, month);
      heading = MESES[month - 1].charAt(0).toUpperCase() + MESES[month - 1].slice(1);
    }
    if (title) title.textContent = heading;

    var monthAllBtn = document.getElementById('fest-month-all');
    if (monthAllBtn) {
      monthAllBtn.hidden = !selectedIso;
    }

    if (!list.length) {
      box.innerHTML = '<div class="fest-list__empty"><i class="fas fa-calendar" aria-hidden="true"></i><p>No hay Festividades en este periodo.</p></div>';
      return;
    }

    box.innerHTML = list.map(function (it) {
      var active = selectedIso && String(it.fecha_iso || '') === selectedIso ? ' is-active' : '';
      var meta = [];
      if (it.categoria_nombre) {
        meta.push('<span><i class="fas fa-tag" aria-hidden="true"></i> ' + esc(it.categoria_nombre) + '</span>');
      }
      if (it.lugar) {
        meta.push('<span><i class="fas fa-map-marker-alt" aria-hidden="true"></i> ' + esc(it.lugar) + '</span>');
      }
      return (
        '<a class="fest-list__item' + active + '" href="' + esc(it.url || '#') + '">' +
          '<div class="fest-list__date">' +
            '<span class="fest-list__date-day">' + esc(String(it.dia || '')) + '</span>' +
            '<span class="fest-list__date-mon">' + esc(MESES_CORTOS[(Number(it.mes) || 1) - 1] || '') + '</span>' +
          '</div>' +
          '<div class="fest-list__body">' +
            '<span class="fest-list__chip"><i class="fas fa-star" aria-hidden="true"></i> Festividades</span>' +
            '<h3 class="fest-list__name">' + esc(it.titulo || '') + '</h3>' +
            (meta.length ? '<p class="fest-list__meta">' + meta.join('') + '</p>' : '') +
          '</div>' +
          '<span class="fest-list__go" aria-hidden="true"><i class="fas fa-chevron-right"></i></span>' +
        '</a>'
      );
    }).join('');
  }

  function paint() {
    renderCalendar();
    renderList();
  }

  function loadYear(y, then) {
    if (y === loadedYear && items.length) {
      then();
      return;
    }
    var api = init.api || '/models/festividades_listar.php';
    fetch(api + '?year=' + encodeURIComponent(String(y)))
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (data && data.ok && Array.isArray(data.items)) {
          items = data.items;
          loadedYear = y;
        }
        then();
      })
      .catch(function () { then(); });
  }

  function shiftMonth(delta) {
    month += delta;
    if (month < 1) {
      month = 12;
      year -= 1;
    } else if (month > 12) {
      month = 1;
      year += 1;
    }
    selectedIso = '';
    loadYear(year, paint);
  }

  document.getElementById('fest-prev')?.addEventListener('click', function () {
    shiftMonth(-1);
  });
  document.getElementById('fest-next')?.addEventListener('click', function () {
    shiftMonth(1);
  });
  document.getElementById('fest-today')?.addEventListener('click', function () {
    var now = new Date();
    year = now.getFullYear();
    month = now.getMonth() + 1;
    selectedIso = todayIso;
    loadYear(year, paint);
  });
  document.getElementById('fest-month-all')?.addEventListener('click', function () {
    selectedIso = '';
    paint();
  });

  document.getElementById('fest-cal-grid')?.addEventListener('click', function (ev) {
    var btn = ev.target.closest('button[data-iso]');
    if (!btn) return;
    var iso = btn.getAttribute('data-iso') || '';
    selectedIso = selectedIso === iso ? '' : iso;
    paint();
    var list = document.getElementById('fest-list-items');
    if (list) list.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  });

  paint();
})();
