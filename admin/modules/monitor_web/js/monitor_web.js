(function () {
  'use strict';

  var API = (typeof adminModuleUrl === 'function')
    ? adminModuleUrl('models/monitor_web_model.php')
    : 'models/monitor_web_model.php';
  var PER_PAGE_OPTIONS = [15, 25, 50, 100];
  var state = {
    tablasPage: 1,
    tablasPerPage: 15,
    tablasQ: '',
    tablasSort: { col: 'total_bytes', dir: 'desc' },
    carpetasSort: { col: 'bytes', dir: 'desc' },
    _allCarpetas: null,
    lastPayload: null,
    loading: false,
  };

  var NIVEL_ORDER = { alta: 0, media: 1, baja: 2, ok: 3 };

  function rowSortValue(row, col) {
    var v = row[col];
    if (col === 'nivel') {
      return NIVEL_ORDER[String(v || 'ok').toLowerCase()] ?? 9;
    }
    if (col === 'approx_rows' || col === 'data_bytes' || col === 'index_bytes' || col === 'total_bytes' || col === 'files' || col === 'bytes' || col === 'pct_img') {
      return Number(v) || 0;
    }
    return v;
  }

  function compareValues(a, b) {
    if (typeof a === 'number' && typeof b === 'number') {
      return a - b;
    }
    return String(a ?? '').localeCompare(String(b ?? ''), 'es', { sensitivity: 'base', numeric: true });
  }

  function sortRows(rows, col, dir) {
    var mult = dir === 'asc' ? 1 : -1;
    return rows.slice().sort(function (ra, rb) {
      var cmp = compareValues(rowSortValue(ra, col), rowSortValue(rb, col));
      if (cmp !== 0) return cmp * mult;
      return String(ra.table_name || ra.path || '').localeCompare(String(rb.table_name || rb.path || ''), 'es');
    });
  }

  function updateSortHeaders(tableId, sortState) {
    document.querySelectorAll('#' + tableId + ' thead th.sortable').forEach(function (th) {
      th.classList.remove('asc', 'desc');
      if (th.getAttribute('data-sort') === sortState.col) {
        th.classList.add(sortState.dir === 'asc' ? 'asc' : 'desc');
      }
    });
  }

  function bindSortableTable(tableId, sortState, onChange) {
    document.querySelectorAll('#' + tableId + ' thead th.sortable').forEach(function (th) {
      th.addEventListener('click', function () {
        var col = th.getAttribute('data-sort') || '';
        if (!col) return;
        if (sortState.col === col) {
          sortState.dir = sortState.dir === 'asc' ? 'desc' : 'asc';
        } else {
          sortState.col = col;
          sortState.dir = (col === 'table_name' || col === 'path' || col === 'engine') ? 'asc' : 'desc';
        }
        updateSortHeaders(tableId, sortState);
        if (typeof onChange === 'function') onChange();
      });
    });
    updateSortHeaders(tableId, sortState);
  }

  function esc(s) {
    if (typeof escapeHtml === 'function') return escapeHtml(s);
    return String(s ?? '').replace(/[&<>"']/g, function (c) {
      return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
    });
  }

  function showMsg(text, ok) {
    var el = document.getElementById('admin-message');
    if (!el) return;
    el.style.display = 'block';
    el.className = 'admin-message ' + (ok ? 'success' : 'error');
    el.textContent = text;
  }

  function nivelBadge(nivel) {
    var map = {
      ok: ['ok', 'OK'],
      media: ['media', 'Atención'],
      alta: ['alta', 'Crítico'],
      baja: ['baja', 'Info'],
    };
    var cfg = map[nivel] || map.ok;
    return '<span class="monitor-badge monitor-badge--' + esc(cfg[0]) + '">' + esc(cfg[1]) + '</span>';
  }

  function checkBadge(ok) {
    return ok
      ? '<span class="monitor-badge monitor-badge--ok">OK</span>'
      : '<span class="monitor-badge monitor-badge--alta">Revisar</span>';
  }

  function setScannedAt(text, cached) {
    var el = document.getElementById('monitor-scanned-at');
    if (!el) return;
    var suffix = cached ? ' (desde caché, máx. 5 min)' : ' (escaneo en vivo)';
    el.textContent = text ? ('Última actualización: ' + text + suffix) : '';
  }

  function paintResumen(resumen, criticosCount) {
    if (!resumen) return;
    var set = function (id, val) {
      var el = document.getElementById(id);
      if (el) el.textContent = val;
    };
    set('kpi-db-size', resumen.db_total_human || '—');
    set('kpi-db-tables', 'Tablas: ' + (resumen.db_table_count ?? '—'));
    set('kpi-img-size', resumen.img_total_human || '—');
    set('kpi-cache-size', resumen.cache_data_human || '—');
    set('kpi-disk-free', (resumen.disk_free_human || '—') + (resumen.disk_free_pct != null ? ' (' + resumen.disk_free_pct + '%)' : ''));
    set('kpi-disk-total', 'Total: ' + (resumen.disk_total_human || '—'));
    set('kpi-php-version', resumen.php_version || '—');
    var mc = resumen.memcached_configured
      ? (resumen.memcached_ok ? 'Conectado' : 'Sin respuesta')
      : 'No configurado';
    set('kpi-memcached', 'Memcached: ' + mc);
    set('kpi-alertas-count', String(criticosCount ?? 0));
    set('kpi-ip-ban-count', String(resumen.ip_ban_activos ?? 0));
  }

  function paintCriticos(items) {
    var box = document.getElementById('monitor-criticos-list');
    if (!box) return;
    if (!items || !items.length) {
      box.innerHTML = '<p class="admin-muted">Sin alertas críticas. El sistema no reporta problemas según los umbrales configurados.</p>';
      return;
    }
    box.innerHTML = items.map(function (a) {
      return (
        '<article class="monitor-alert monitor-alert--' + esc(a.nivel || 'baja') + '">' +
          '<p class="monitor-alert__title">' + esc(a.titulo || '') + ' ' + nivelBadge(a.nivel || 'baja') + '</p>' +
          '<p class="monitor-alert__detail">' + esc(a.detalle || '') + '</p>' +
          '<p class="monitor-alert__rec"><strong>Recomendación:</strong> ' + esc(a.recomendacion || '') + '</p>' +
        '</article>'
      );
    }).join('');
  }

  function paintTablas(rows, nota) {
    var tbody = document.querySelector('#tabla-monitor-db tbody');
    var notaEl = document.getElementById('monitor-tablas-nota');
    if (notaEl) notaEl.textContent = nota || '';
    if (!tbody) return;
    if (!rows || !rows.length) {
      tbody.innerHTML = '<tr><td colspan="7">Sin tablas que coincidan.</td></tr>';
      return;
    }
    tbody.innerHTML = rows.map(function (r) {
      return (
        '<tr>' +
          '<td><code>' + esc(r.table_name) + '</code></td>' +
          '<td>' + esc(String(r.approx_rows ?? 0)) + '</td>' +
          '<td>' + esc(r.data_human || '') + '</td>' +
          '<td>' + esc(r.index_human || '') + '</td>' +
          '<td><strong>' + esc(r.total_human || '') + '</strong></td>' +
          '<td>' + esc(r.engine || '') + '</td>' +
          '<td>' + nivelBadge(r.nivel || 'ok') + '</td>' +
        '</tr>'
      );
    }).join('');
  }

  function paintCarpetas(data) {
    var tbody = document.querySelector('#tabla-monitor-carpetas tbody');
    var totalEl = document.getElementById('monitor-img-total');
    if (totalEl && data) {
      var extra = data.total_img_truncado ? ' (conteo parcial por límite de archivos)' : '';
      totalEl.textContent = 'Total img/: ' + (data.total_img_human || '—') + ' · ' + (data.total_img_files ?? 0) + ' archivos' + extra;
    }
    if (!tbody) return;
    var folders = (data && data.folders) ? data.folders.slice() : [];
    state._allCarpetas = folders;
    if (!folders.length) {
      tbody.innerHTML = '<tr><td colspan="5">Sin datos de carpetas.</td></tr>';
      return;
    }
    folders = sortRows(folders, state.carpetasSort.col, state.carpetasSort.dir);
    updateSortHeaders('tabla-monitor-carpetas', state.carpetasSort);
    tbody.innerHTML = folders.map(function (f) {
      var trunc = f.truncado ? ' (parcial)' : '';
      var exists = f.exists ? '' : ' — no existe';
      return (
        '<tr>' +
          '<td><code>' + esc(f.path) + '</code>' + esc(exists) + '</td>' +
          '<td>' + esc(String(f.files ?? 0)) + esc(trunc) + '</td>' +
          '<td>' + esc(f.size_human || '') + '</td>' +
          '<td>' + esc(String(f.pct_img ?? 0)) + '%</td>' +
          '<td>' + (f.exists ? nivelBadge(f.nivel || 'ok') : '<span class="monitor-badge monitor-badge--off">—</span>') + '</td>' +
        '</tr>'
      );
    }).join('');
  }

  function paintSistema(data) {
    var tbody = document.querySelector('#tabla-monitor-sistema tbody');
    if (!tbody) return;
    var checks = (data && data.checks) ? data.checks : [];
    if (!checks.length) {
      tbody.innerHTML = '<tr><td colspan="4">Sin datos.</td></tr>';
      return;
    }
    tbody.innerHTML = checks.map(function (c) {
      return (
        '<tr>' +
          '<td>' + esc(c.label || '') + '</td>' +
          '<td>' + esc(c.valor || '') + '</td>' +
          '<td>' + esc(c.detalle || '') + '</td>' +
          '<td>' + checkBadge(!!c.ok) + '</td>' +
        '</tr>'
      );
    }).join('');
  }

  function refreshTablasView() {
    if (state._allTables) {
      applyTablasFilterClient(state._allTables);
      return Promise.resolve();
    }
    return loadTablas(false);
  }

  function paintTablasPagination(pag) {
    var container = document.getElementById('pagination-container');
    if (!container || typeof AdminPagination === 'undefined' || !pag) return;
    AdminPagination.render(container, {
      currentPage: pag.page || 1,
      totalPages: pag.total_pages || 1,
      totalItems: pag.total_items || 0,
      perPage: pag.per_page || state.tablasPerPage,
      allowedPerPage: PER_PAGE_OPTIONS,
      onPageChange: function (p) {
        state.tablasPage = p;
        refreshTablasView();
      },
      onPerPageChange: function (n) {
        state.tablasPerPage = n;
        state.tablasPage = 1;
        refreshTablasView();
      },
    });
  }

  function parseJsonResponse(r) {
    return r.text().then(function (text) {
      try {
        return JSON.parse(text);
      } catch (e) {
        var snippet = String(text || '').replace(/\s+/g, ' ').trim().slice(0, 180);
        throw new Error('La API no devolvió JSON válido. ' + (snippet || 'Respuesta vacía'));
      }
    });
  }

  function fetchJson(params) {
    return fetch(API + '?' + params.toString(), { credentials: 'same-origin' })
      .then(parseJsonResponse);
  }

  function limpiarCache() {
    if (!window.confirm('¿Vaciar la caché de aplicación (core/cache/data)? No afecta rate limits.')) {
      return Promise.resolve();
    }
    var btn = document.getElementById('btn-monitor-limpiar-cache');
    if (btn) btn.disabled = true;

    var fd = new FormData();
    fd.append('action', 'limpiar_cache');
    if (typeof window.ADMIN_CSRF === 'string' && window.ADMIN_CSRF) {
      fd.append('csrf_token', window.ADMIN_CSRF);
    }

    var postFetch = (typeof adminFetch === 'function')
      ? adminFetch(API, { method: 'POST', body: fd })
      : fetch(API, { method: 'POST', body: fd, credentials: 'same-origin' });

    return postFetch
      .then(parseJsonResponse)
      .then(function (json) {
        if (!json.ok) throw new Error(json.msg || 'No se pudo limpiar la caché');
        showMsg(json.msg || 'Caché limpiada', true);
        state._allTables = null;
        return loadTodo(true);
      })
      .catch(function (e) {
        showMsg(e.message || 'Error al limpiar la caché', false);
      })
      .finally(function () {
        if (btn) btn.disabled = false;
      });
  }

  function loadTodo(refresh) {
    if (state.loading) return Promise.resolve();
    state.loading = true;
    var btn = document.getElementById('btn-monitor-refresh');
    if (btn) btn.disabled = true;

    var params = new URLSearchParams({ action: 'todo' });
    if (refresh) params.set('refresh', '1');

    return fetchJson(params)
      .then(function (json) {
        if (!json.ok) throw new Error(json.msg || 'Error al cargar monitor');
        state.lastPayload = json;
        paintResumen(json.resumen, (json.criticos || []).length);
        paintCriticos(json.criticos || []);
        paintCarpetas(json.directories || null);
        paintSistema(json.sistema || null);
        setScannedAt(json.scanned_at || (json.resumen && json.resumen.scanned_at), !!json.cached);

        var allTables = json.tables || [];
        state._allTables = allTables;
        return loadTablasFromCache(false).then(function () {
          return loadIpBans();
        });
      })
      .catch(function (e) {
        showMsg(e.message || 'No se pudo cargar el monitor', false);
        paintCriticos([]);
        var tbDb = document.querySelector('#tabla-monitor-db tbody');
        if (tbDb) tbDb.innerHTML = '<tr><td colspan="7">Error al cargar datos.</td></tr>';
        var tbCar = document.querySelector('#tabla-monitor-carpetas tbody');
        if (tbCar) tbCar.innerHTML = '<tr><td colspan="5">Error al cargar datos.</td></tr>';
        var tbSys = document.querySelector('#tabla-monitor-sistema tbody');
        if (tbSys) tbSys.innerHTML = '<tr><td colspan="4">Error al cargar datos.</td></tr>';
      })
      .finally(function () {
        state.loading = false;
        if (btn) btn.disabled = false;
      });
  }

  function loadTablasFromCache(refresh) {
    var all = state._allTables;
    if (all && !refresh) {
      applyTablasFilterClient(all);
      return Promise.resolve();
    }
    return loadTablas(refresh);
  }

  function applyTablasFilterClient(all) {
    var q = state.tablasQ.trim().toLowerCase();
    var filtered = all;
    if (q) {
      filtered = all.filter(function (r) {
        return String(r.table_name || '').toLowerCase().indexOf(q) !== -1;
      });
    }
    filtered = sortRows(filtered, state.tablasSort.col, state.tablasSort.dir);
    updateSortHeaders('tabla-monitor-db', state.tablasSort);
    var perPage = state.tablasPerPage;
    var page = state.tablasPage;
    var total = filtered.length;
    var totalPages = Math.max(1, Math.ceil(total / perPage));
    if (page > totalPages) page = totalPages;
    state.tablasPage = page;
    var offset = (page - 1) * perPage;
    var slice = filtered.slice(offset, offset + perPage);
    paintTablas(slice, 'TABLE_ROWS es aproximado en InnoDB.');
    paintTablasPagination({
      page: page,
      per_page: perPage,
      total_items: total,
      total_pages: totalPages,
    });
  }

  function loadTablas(refresh) {
    var params = new URLSearchParams({
      action: 'tablas',
      page: '1',
      per_page: '500',
    });
    if (state.tablasQ) params.set('q', state.tablasQ);
    if (refresh) params.set('refresh', '1');

    return fetchJson(params)
      .then(function (json) {
        if (!json.ok) throw new Error(json.msg || 'Error al cargar tablas');
        state._allTables = json.data || [];
        state.tablasPage = 1;
        applyTablasFilterClient(state._allTables);
      })
      .catch(function (e) {
        showMsg(e.message || 'Error al cargar tablas', false);
      });
  }

  function bindFilters() {
    var filtersRoot = document.querySelector('[data-admin-filters]');
    var moduleFilters = (filtersRoot && filtersRoot._adminFiltersInstance)
      ? filtersRoot._adminFiltersInstance
      : (typeof AdminFilters !== 'undefined' ? AdminFilters.init(filtersRoot) : null);

    var btnApply = document.getElementById('btn-filtrar-tablas');
    var btnClear = document.getElementById('btn-limpiar-tablas');
    var input = document.getElementById('filter-tabla-nombre');

    if (btnApply) {
      btnApply.addEventListener('click', function () {
        state.tablasQ = input ? input.value.trim() : '';
        state.tablasPage = 1;
        refreshTablasView();
        moduleFilters?.refreshBadge();
      });
    }
    if (btnClear) {
      btnClear.addEventListener('click', function () {
        if (input) input.value = '';
        state.tablasQ = '';
        state.tablasPage = 1;
        refreshTablasView();
        moduleFilters?.refreshBadge();
      });
    }
    if (input) {
      input.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') {
          e.preventDefault();
          if (btnApply) btnApply.click();
        }
      });
    }
  }

  function origenLabel(origen) {
    var map = {
      manual: 'Manual',
      auto_login: 'Auto login',
      auto_rate: 'Auto rate',
      auto_abuso: 'Auto abuso',
    };
    return map[origen] || origen || '—';
  }

  function paintIpBans(rows) {
    var tbody = document.querySelector('#tabla-ip-bans tbody');
    if (!tbody) return;
    if (!rows || !rows.length) {
      tbody.innerHTML = '<tr><td colspan="6">No hay IPs bloqueadas activas.</td></tr>';
      return;
    }
    tbody.innerHTML = rows.map(function (r) {
      return (
        '<tr>' +
          '<td><code>' + esc(r.ip) + '</code></td>' +
          '<td>' + esc(r.motivo || '') + '</td>' +
          '<td>' + esc(origenLabel(r.origen)) + '</td>' +
          '<td>' + esc(r.expira_at || 'Indefinido') + '</td>' +
          '<td>' + esc(r.creado_at || '') + '</td>' +
          '<td>' +
            '<button type="button" class="btn secondary small btn-desbanear" data-ip="' + esc(r.ip) + '">Desbanear</button> ' +
            '<button type="button" class="btn secondary small btn-ver-eventos-ip" data-ip="' + esc(r.ip) + '">Eventos</button>' +
          '</td>' +
        '</tr>'
      );
    }).join('');
  }

  function paintIpEventos(rows) {
    var tbody = document.querySelector('#tabla-ip-eventos tbody');
    if (!tbody) return;
    if (!rows || !rows.length) {
      tbody.innerHTML = '<tr><td colspan="5">Sin eventos registrados.</td></tr>';
      return;
    }
    tbody.innerHTML = rows.map(function (r) {
      return (
        '<tr>' +
          '<td>' + esc(r.creado_at || '') + '</td>' +
          '<td><code>' + esc(r.ip) + '</code></td>' +
          '<td>' + esc(r.tipo || '') + '</td>' +
          '<td>' + esc(r.detalle || '') + '</td>' +
          '<td><code>' + esc(r.ruta || '') + '</code></td>' +
        '</tr>'
      );
    }).join('');
  }

  function loadIpBans() {
    return fetchJson(new URLSearchParams({ action: 'listar_bans' }))
      .then(function (json) {
        if (!json.ok) throw new Error(json.msg || 'Error al listar bans');
        paintIpBans(json.data || []);
        var kpi = document.getElementById('kpi-ip-ban-count');
        if (kpi) kpi.textContent = String(json.total ?? (json.data || []).length);
      })
      .catch(function (e) {
        showMsg(e.message || 'Error al cargar bans', false);
        paintIpBans([]);
      });
  }

  function loadIpEventos(ip) {
    var params = new URLSearchParams({ action: 'listar_eventos', limit: '50' });
    if (ip) params.set('ip', ip);
    return fetchJson(params)
      .then(function (json) {
        if (!json.ok) throw new Error(json.msg || 'Error al listar eventos');
        paintIpEventos(json.data || []);
      })
      .catch(function (e) {
        showMsg(e.message || 'Error al cargar eventos', false);
        paintIpEventos([]);
      });
  }

  function bindIpBan() {
    var form = document.getElementById('form-ip-ban');
    if (form) {
      form.addEventListener('submit', function (e) {
        e.preventDefault();
        var ip = (document.getElementById('ban-ip') || {}).value || '';
        var motivo = (document.getElementById('ban-motivo') || {}).value || '';
        var duracion = (document.getElementById('ban-duracion') || {}).value || 'indefinido';
        ip = String(ip).trim();
        if (!ip) {
          showMsg('Indica una IP válida', false);
          return;
        }
        var btn = document.getElementById('btn-banear-ip');
        if (btn) btn.disabled = true;
        var fd = new FormData();
        fd.append('action', 'banear_ip');
        fd.append('ip', ip);
        fd.append('motivo', String(motivo).trim());
        fd.append('duracion', duracion);
        var postFetch = (typeof adminFetch === 'function')
          ? adminFetch(API, { method: 'POST', body: fd })
          : fetch(API, { method: 'POST', body: fd, credentials: 'same-origin' });
        postFetch
          .then(parseJsonResponse)
          .then(function (json) {
            if (!json.ok) throw new Error(json.msg || 'No se pudo banear');
            showMsg(json.msg || 'IP bloqueada', true);
            form.reset();
            var dur = document.getElementById('ban-duracion');
            if (dur) dur.value = '24h';
            return loadIpBans();
          })
          .catch(function (err) {
            showMsg(err.message || 'Error al banear', false);
          })
          .finally(function () {
            if (btn) btn.disabled = false;
          });
      });
    }

    document.getElementById('tabla-ip-bans')?.addEventListener('click', function (e) {
      var t = e.target;
      if (!(t instanceof Element)) return;
      var des = t.closest('.btn-desbanear');
      if (des) {
        var ip = des.getAttribute('data-ip') || '';
        if (!ip || !window.confirm('¿Desbanear ' + ip + '?')) return;
        var fd = new FormData();
        fd.append('action', 'desbanear_ip');
        fd.append('ip', ip);
        var postFetch = (typeof adminFetch === 'function')
          ? adminFetch(API, { method: 'POST', body: fd })
          : fetch(API, { method: 'POST', body: fd, credentials: 'same-origin' });
        postFetch
          .then(parseJsonResponse)
          .then(function (json) {
            if (!json.ok) throw new Error(json.msg || 'No se pudo desbanear');
            showMsg(json.msg || 'IP desbloqueada', true);
            return loadIpBans();
          })
          .catch(function (err) {
            showMsg(err.message || 'Error al desbanear', false);
          });
        return;
      }
      var ev = t.closest('.btn-ver-eventos-ip');
      if (ev) {
        var ipEv = ev.getAttribute('data-ip') || '';
        var input = document.getElementById('filter-eventos-ip');
        if (input) input.value = ipEv;
        loadIpEventos(ipEv);
      }
    });

    document.getElementById('btn-cargar-eventos')?.addEventListener('click', function () {
      var input = document.getElementById('filter-eventos-ip');
      loadIpEventos(input ? input.value.trim() : '');
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    if (!document.getElementById('monitor-web-content')) return;
    bindFilters();
    bindSortableTable('tabla-monitor-db', state.tablasSort, function () {
      state.tablasPage = 1;
      refreshTablasView();
    });
    bindSortableTable('tabla-monitor-carpetas', state.carpetasSort, function () {
      if (state.lastPayload && state.lastPayload.directories) {
        paintCarpetas(state.lastPayload.directories);
      } else if (state._allCarpetas) {
        paintCarpetas({ folders: state._allCarpetas });
      }
    });
    document.getElementById('btn-monitor-refresh')?.addEventListener('click', function () {
      state._allTables = null;
      loadTodo(true);
    });
    document.getElementById('btn-monitor-limpiar-cache')?.addEventListener('click', function () {
      limpiarCache();
    });
    bindIpBan();
    loadTodo(false);
  });
})();
