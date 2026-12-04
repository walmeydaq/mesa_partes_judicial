(function () {
  'use strict';

  var API = (typeof adminModuleUrl === 'function')
    ? adminModuleUrl('models/cupones_model.php')
    : 'models/cupones_model.php';
  var page = 1;
  var perPage = 15;
  var filtros = { q: '', estado: '', tipo: '', modulo: '' };
  var ordenActual = { col: 'fecha_creacion', dir: 'DESC' };
  var moduleFilters = null;
  var ADMIN_PER_PAGE_OPTIONS = [15, 25, 50, 100];
  var panelList = document.getElementById('panel-cup-list');
  var panelForm = document.getElementById('panel-cup-form');
  var form = document.getElementById('form-cupon');
  var msgEl = document.getElementById('cup-msg');

  function esc(s) {
    return typeof escapeHtml === 'function'
      ? escapeHtml(s)
      : String(s ?? '').replace(/[&<>"']/g, function (c) {
          return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
        });
  }

  function adminEmptyRow(cols, icon, message) {
    if (typeof AdminEmptyState !== 'undefined') {
      return AdminEmptyState.tableRow(cols, { icon: icon, message: message });
    }
    return '<tr><td colspan="' + cols + '" style="text-align:center;">' + (typeof esc === 'function' ? esc(message) : String(message || '')) + '</td></tr>';
  }

  function showMsg(text, ok) {
    if (!msgEl) return;
    msgEl.textContent = text;
    msgEl.className = 'admin-message ' + (ok ? 'success' : 'error');
    msgEl.style.display = 'block';
  }

  function csrfToken() {
    if (window.ADMIN_CSRF) return String(window.ADMIN_CSRF);
    var meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? String(meta.getAttribute('content') || '') : '';
  }

  function appendCsrf(fd) {
    var token = csrfToken();
    if (token && !fd.has('csrf_token')) fd.append('csrf_token', token);
    return fd;
  }

  function fetchJSON(url, options) {
    options = options || {};
    options.credentials = options.credentials || 'same-origin';
    if (String(options.method || 'GET').toUpperCase() === 'POST' && options.body instanceof FormData) {
      options.body = appendCsrf(options.body);
    }
    return fetch(url, options).then(function (r) {
      return r.text().then(function (text) {
        try {
          return JSON.parse(text);
        } catch (err) {
          console.error('Respuesta inválida:', text);
          throw new Error('Respuesta inválida del servidor');
        }
      });
    });
  }

  function leerFiltros() {
    return {
      q: (document.getElementById('cup-busqueda') || {}).value || '',
      estado: (document.getElementById('cup-f-estado') || {}).value || '',
      tipo: (document.getElementById('cup-f-tipo') || {}).value || '',
      modulo: (document.getElementById('cup-f-modulo') || {}).value || '',
    };
  }

  function listQuery() {
    var params = new URLSearchParams({
      action: 'listar',
      page: String(page),
      per_page: String(perPage),
      sort: ordenActual.col,
      dir: ordenActual.dir,
    });
    if (filtros.q.trim()) params.set('q', filtros.q.trim());
    if (filtros.estado) params.set('estado', filtros.estado);
    if (filtros.tipo) params.set('tipo', filtros.tipo);
    if (filtros.modulo) params.set('modulo', filtros.modulo);
    return '?' + params.toString();
  }

  function fmtModulo(c) {
    return (c.modulo === 'comunidad') ? 'Comunidad' : 'Directorio';
  }

  function fmtValor(c) {
    var v = parseFloat(c.valor || 0).toFixed(2);
    return c.tipo_descuento === 'monto_fijo' ? ('S/ ' + v) : (v + '%');
  }

  function fmtVigencia(c) {
    var ini = c.fecha_inicio ? String(c.fecha_inicio).slice(0, 10) : '—';
    var fin = c.fecha_fin ? String(c.fecha_fin).slice(0, 10) : '—';
    return esc(ini) + ' / ' + esc(fin);
  }

  function fmtUsos(c) {
    var actual = c.usos_actuales != null ? c.usos_actuales : 0;
    var max = c.usos_max != null && c.usos_max !== '' ? c.usos_max : '∞';
    return esc(actual) + ' / ' + esc(max);
  }

  function actualizarIconosOrden() {
    document.querySelectorAll('#tabla-cupones th.sortable').forEach(function (th) {
      th.classList.remove('asc', 'desc');
      if (th.dataset.sort === ordenActual.col) {
        th.classList.add(ordenActual.dir.toLowerCase());
      }
    });
  }

  function paintPagination(pag) {
    var container = document.getElementById('pagination-container');
    if (!container || typeof AdminPagination === 'undefined' || !pag) return;
    AdminPagination.render(container, {
      currentPage: pag.page ?? page,
      totalPages: pag.total_pages ?? 1,
      totalItems: pag.total_items ?? 0,
      perPage: pag.per_page ?? perPage,
      allowedPerPage: ADMIN_PER_PAGE_OPTIONS,
      onPageChange: function (p) {
        page = p;
        loadListado();
      },
      onPerPageChange: function (n) {
        perPage = n;
        page = 1;
        loadListado();
      },
    });
  }

  function resetForm() {
    form.reset();
    document.getElementById('cup-id').value = '';
    document.getElementById('cup-tipo').value = 'porcentaje';
    document.getElementById('cup-valor').value = '10';
    document.getElementById('cup-estado').value = 'activo';
    document.getElementById('cup-modulo').value = '';
    document.getElementById('cup-codigo').value = '';
    document.getElementById('cup-form-title').textContent = 'Registrar cupón';
    if (msgEl) msgEl.style.display = 'none';
  }

  function mostrarFormulario(mostrar) {
    if (mostrar) {
      var masivos = document.getElementById('panel-cup-masivos');
      if (masivos) masivos.style.display = 'none';
      panelForm.style.display = 'block';
      setTimeout(function () {
        panelForm.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }, 50);
    } else {
      panelForm.style.display = 'none';
      panelList.scrollIntoView({ behavior: 'smooth', block: 'start' });
      resetForm();
    }
  }

  function loadListado() {
    var tbody = document.querySelector('#tabla-cupones tbody');
    if (!tbody) return;
    var pagBox = document.getElementById('pagination-container');
    if (pagBox) pagBox.innerHTML = '';
    tbody.innerHTML = '<tr><td colspan="10" style="text-align:center;">Cargando...</td></tr>';

    fetchJSON(API + listQuery())
      .then(function (d) {
        if (!d.ok) {
          tbody.innerHTML = adminEmptyRow(10, 'fas fa-circle-exclamation', d.msg || 'Error');
          return;
        }
        actualizarIconosOrden();
        if (d.pagination) {
          perPage = d.pagination.per_page || perPage;
          page = d.pagination.page || page;
        }
        var rows = d.data || [];
        if (!rows.length) {
          tbody.innerHTML = adminEmptyRow(10, 'fas fa-ticket', 'No hay cupones.');
          paintPagination(d.pagination);
          return;
        }
        tbody.innerHTML = rows.map(function (c) {
          var waRow = {
            whatsapp: c.dest_whatsapp,
            telefono: c.dest_telefono,
            usuario_nombre: c.dest_nombre,
            modulo: c.modulo,
          };
          var vLab = fmtValor(c);
          var textoWa = mensajeWaCupon(waRow, c.codigo, vLab);
          var tieneDestino = !!(soloDigitos(c.dest_whatsapp || '') || soloDigitos(c.dest_telefono || ''));
          var waBtn = tieneDestino
            ? ('<a class="btn small secondary" href="' + esc(waHref(waRow, textoWa)) + '" target="_blank" rel="noopener" title="Notificar por WhatsApp"><i class="fab fa-whatsapp" aria-hidden="true"></i></a> ')
            : ('<button type="button" class="btn small secondary btn-wa-cup" data-codigo="' + esc(c.codigo) + '" data-valor="' + esc(vLab) + '" data-modulo="' + esc(c.modulo || 'directorio') + '" title="Notificar por WhatsApp"><i class="fab fa-whatsapp" aria-hidden="true"></i></button> ');
          return (
            '<tr data-id="' + esc(c.id_cupon) + '">' +
              '<td><code>' + esc(c.codigo) + '</code></td>' +
              '<td>' + esc(fmtModulo(c)) + '</td>' +
              '<td>' + esc(c.tipo_descuento === 'monto_fijo' ? 'Monto fijo' : 'Porcentaje') + '</td>' +
              '<td>' + esc(fmtValor(c)) + '</td>' +
              '<td style="font-size:0.85rem;">' + fmtVigencia(c) + '</td>' +
              '<td>' + fmtUsos(c) + '</td>' +
              '<td>' + esc(c.lote || '—') + '</td>' +
              '<td>' + esc(c.estado) + '</td>' +
              '<td style="font-size:0.85rem;color:#6b7280;">' + esc(String(c.fecha_creacion || '').slice(0, 16).replace('T', ' ')) + '</td>' +
              '<td class="admin-table__actions">' +
                waBtn +
                '<button type="button" class="btn small secondary btn-hist-cup" data-id="' + esc(c.id_cupon) + '" data-codigo="' + esc(c.codigo) + '" title="Historial"><i class="fas fa-history" aria-hidden="true"></i></button> ' +
                '<button type="button" class="btn small secondary btn-edit-cup" data-id="' + esc(c.id_cupon) + '" title="Editar"><i class="fas fa-edit" aria-hidden="true"></i></button> ' +
                '<button type="button" class="btn small danger btn-del-cup" data-id="' + esc(c.id_cupon) + '" title="Eliminar"><i class="fas fa-trash" aria-hidden="true"></i></button>' +
              '</td>' +
            '</tr>'
          );
        }).join('');
        paintPagination(d.pagination);
      })
      .catch(function () {
        showMsg('No se pudo cargar el listado.', false);
        tbody.innerHTML = adminEmptyRow(10, 'fas fa-wifi', 'Error al cargar.');
      });
  }

  function editar(id) {
    fetchJSON(API + '?action=obtener&id=' + encodeURIComponent(id))
      .then(function (d) {
        if (!d.ok || !d.data) {
          showMsg(d.msg || 'No se pudo cargar', false);
          return;
        }
        var c = d.data;
        document.getElementById('cup-id').value = c.id_cupon || '';
        document.getElementById('cup-codigo').value = c.codigo || '';
        document.getElementById('cup-tipo').value = c.tipo_descuento || 'porcentaje';
        document.getElementById('cup-valor').value = c.valor != null ? c.valor : '0';
        document.getElementById('cup-estado').value = c.estado || 'activo';
        document.getElementById('cup-modulo').value = c.modulo || 'directorio';
        document.getElementById('cup-fecha-inicio').value = c.fecha_inicio ? String(c.fecha_inicio).slice(0, 10) : '';
        document.getElementById('cup-fecha-fin').value = c.fecha_fin ? String(c.fecha_fin).slice(0, 10) : '';
        document.getElementById('cup-usos-max').value = c.usos_max != null ? c.usos_max : '';
        document.getElementById('cup-form-title').textContent = 'Editar cupón';
        mostrarFormulario(true);
      })
      .catch(function () {
        showMsg('Error al cargar el cupón.', false);
      });
  }

  function openMasivos(show) {
    var panel = document.getElementById('panel-cup-masivos');
    if (!panel) return;
    if (show) {
      if (panelForm) panelForm.style.display = 'none';
      panel.style.display = 'block';
      setTimeout(function () {
        panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }, 50);
    } else {
      panel.style.display = 'none';
      if (panelList) panelList.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
  }

  var histState = { id: 0, codigo: '', page: 1, perPage: 15 };

  function cerrarHistorial() {
    var modal = document.getElementById('cup-hist-modal');
    if (modal) modal.style.display = 'none';
  }

  function paintHistPagination(pag) {
    var container = document.getElementById('cup-hist-pagination');
    if (!container || typeof AdminPagination === 'undefined' || !pag) {
      if (container) container.innerHTML = '';
      return;
    }
    AdminPagination.render(container, {
      currentPage: pag.page ?? histState.page,
      totalPages: pag.total_pages ?? 1,
      totalItems: pag.total_items ?? 0,
      perPage: pag.per_page ?? histState.perPage,
      allowedPerPage: ADMIN_PER_PAGE_OPTIONS,
      onPageChange: function (p) {
        histState.page = p;
        cargarHistorial();
      },
      onPerPageChange: function (n) {
        histState.perPage = n;
        histState.page = 1;
        cargarHistorial();
      },
    });
  }

  function cargarHistorial() {
    var tbody = document.getElementById('cup-hist-tbody');
    var sub = document.getElementById('cup-hist-subtitle');
    if (!tbody || !histState.id) return;
    tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;">Cargando...</td></tr>';
    var params = new URLSearchParams({
      action: 'historial',
      id: String(histState.id),
      page: String(histState.page),
      per_page: String(histState.perPage),
    });
    fetchJSON(API + '?' + params.toString())
      .then(function (d) {
        if (!d.ok) {
          tbody.innerHTML = adminEmptyRow(7, 'fas fa-circle-exclamation', d.msg || 'Error');
          paintHistPagination(null);
          return;
        }
        if (sub) {
          var codigo = (d.cupon && d.cupon.codigo) ? d.cupon.codigo : histState.codigo;
          var mod = (d.cupon && d.cupon.modulo === 'comunidad') ? 'Comunidad' : 'Directorio';
          sub.textContent = 'Cupón ' + codigo + ' · Módulo: ' + mod;
        }
        var rows = d.data || [];
        if (!rows.length) {
          tbody.innerHTML = adminEmptyRow(7, 'fas fa-history', 'Sin usos registrados.');
          paintHistPagination(d.pagination);
          return;
        }
        tbody.innerHTML = rows.map(function (r) {
          var nombre = String(r.usuario_nombre || '').trim() || ('#' + (r.id_usuario || '—'));
          var email = r.usuario_email ? ('<div style="font-size:0.8rem;color:#64748b;">' + esc(r.usuario_email) + '</div>') : '';
          var fecha = String(r.fecha_uso || '').slice(0, 16).replace('T', ' ');
          return (
            '<tr>' +
              '<td style="font-size:0.85rem;white-space:nowrap;">' + esc(fecha) + '</td>' +
              '<td>' + esc(r.modulo === 'comunidad' ? 'Comunidad' : 'Directorio') + '</td>' +
              '<td>' + esc(nombre) + email + '</td>' +
              '<td>' + esc(r.detalle || '—') + '</td>' +
              '<td>S/ ' + esc(Number(r.precio_lista || 0).toFixed(2)) + '</td>' +
              '<td>S/ ' + esc(Number(r.descuento || 0).toFixed(2)) + '</td>' +
              '<td>S/ ' + esc(Number(r.importe_cobrar || 0).toFixed(2)) + '</td>' +
            '</tr>'
          );
        }).join('');
        paintHistPagination(d.pagination);
      })
      .catch(function () {
        tbody.innerHTML = adminEmptyRow(7, 'fas fa-wifi', 'Error al cargar historial.');
        paintHistPagination(null);
      });
  }

  function abrirHistorial(id, codigo) {
    histState.id = Number(id) || 0;
    histState.codigo = codigo || '';
    histState.page = 1;
    var modal = document.getElementById('cup-hist-modal');
    if (modal) modal.style.display = 'flex';
    cargarHistorial();
  }

  var vistaActual = 'solicitudes';
  var solPage = 1;
  var solPerPage = 15;
  var solFiltros = { q: '', estado: 'pendiente', modulo: '' };
  var solRowsById = {};
  var opcionesSolicitud = null;

  function soloDigitos(s) {
    return String(s == null ? '' : s).replace(/\D/g, '');
  }

  function waNumero(row) {
    var wa = soloDigitos(row.whatsapp || row.telefono || row.dest_whatsapp || row.dest_telefono);
    if (!wa) return '';
    return wa.length === 9 ? ('51' + wa) : wa;
  }

  function waHref(row, texto) {
    var num = waNumero(row);
    if (!num) return '';
    var url = 'https://wa.me/' + num;
    if (texto) url += '?text=' + encodeURIComponent(texto);
    return url;
  }

  function mensajeWaConsulta(row) {
    var nombre = String(row.usuario_nombre || row.dest_nombre || '').trim() || 'hola';
    var mod = row.modulo === 'comunidad' ? 'Comunidad' : 'Directorio';
    return 'Hola ' + nombre + ', te escribimos de Chincha.pe sobre tu solicitud de cupón para ' + mod + '.';
  }

  function mensajeWaCupon(row, codigo, valorLabel) {
    var nombre = String(row.usuario_nombre || row.dest_nombre || '').trim();
    var saludo = nombre ? ('Hola ' + nombre) : 'Hola';
    var mod = row.modulo === 'comunidad' ? 'Comunidad' : 'Directorio';
    return saludo + ', tu cupón para ' + mod + ' es: *' + codigo + '* (' + valorLabel + '). Úsalo al pagar. — Chincha.pe';
  }

  function normalizarWaInput(raw) {
    var tel = soloDigitos(raw);
    if (!tel) return '';
    if (tel.length === 9) tel = '51' + tel;
    if (tel.length < 10) return '';
    return tel;
  }

  function abrirWhatsappConNumero(numeroRaw, texto) {
    var tel = normalizarWaInput(numeroRaw);
    if (!tel) {
      showMsg('Indica un número de WhatsApp válido (ej. 987654321).', false);
      return false;
    }
    window.open(
      'https://wa.me/' + tel + (texto ? ('?text=' + encodeURIComponent(texto)) : ''),
      '_blank',
      'noopener'
    );
    return true;
  }

  function pedirNumeroWhatsappYEnviar(texto) {
    var raw = window.prompt('Número de WhatsApp del destinatario (ej. 987654321 o 51987654321):', '');
    if (raw === null) return;
    if (!String(raw).trim()) {
      showMsg('Debes indicar un número de WhatsApp.', false);
      return;
    }
    abrirWhatsappConNumero(raw, texto);
  }

  function cargarOpcionesSolicitud() {
    if (opcionesSolicitud) return Promise.resolve(opcionesSolicitud);
    return fetchJSON(API + '?action=opciones_solicitud').then(function (d) {
      if (!d.ok) throw new Error(d.msg || 'No se pudieron cargar opciones');
      opcionesSolicitud = {
        planes: d.planes || [],
        comunidad: d.comunidad || { precio_mensual: 0, precio_anual: 0 },
      };
      return opcionesSolicitud;
    });
  }

  function fmtMoney(n) {
    return 'S/ ' + Number(n || 0).toFixed(2);
  }

  function actualizarPrecioPreview() {
    var preview = document.getElementById('cup-gen-precio-preview');
    if (!preview || !opcionesSolicitud) return;
    var modulo = document.getElementById('cup-gen-modulo').value;
    var periodo = document.getElementById('cup-gen-periodo').value;
    if (modulo === 'comunidad') {
      if (!periodo) {
        preview.textContent = '';
        return;
      }
      var pCom = periodo === 'mensual'
        ? opcionesSolicitud.comunidad.precio_mensual
        : opcionesSolicitud.comunidad.precio_anual;
      preview.textContent = 'Cupón monto fijo: ' + fmtMoney(pCom) + ' (Comunidad ' + periodo + ')';
      return;
    }
    var opt = document.getElementById('cup-gen-plan-opcion');
    var selected = opt && opt.options[opt.selectedIndex] ? opt.options[opt.selectedIndex] : null;
    if (!selected || !selected.value) {
      preview.textContent = '';
      return;
    }
    preview.textContent = 'Cupón monto fijo: ' + fmtMoney(selected.getAttribute('data-precio') || 0)
      + ' (' + selected.textContent + ')';
  }

  function fillPlanOpciones() {
    var sel = document.getElementById('cup-gen-plan-opcion');
    if (!sel || !opcionesSolicitud) return;
    var opts = ['<option value="">Seleccione…</option>'];
    (opcionesSolicitud.planes || []).forEach(function (p) {
      [
        { key: 'mensual', label: 'Mensual', precio: p.precio_mensual },
        { key: 'trimestral', label: 'Trimestral', precio: p.precio_trimestral },
        { key: 'anual', label: 'Anual', precio: p.precio_anual },
      ].forEach(function (per) {
        var precio = Number(per.precio || 0);
        if (precio <= 0) return;
        var val = String(p.id_plan) + '|' + per.key;
        opts.push(
          '<option value="' + esc(val) + '" data-precio="' + esc(precio.toFixed(2)) + '">'
            + esc(String(p.nombre || ('Plan #' + p.id_plan)) + ' · ' + per.label + ' · ' + fmtMoney(precio))
            + '</option>'
        );
      });
    });
    sel.innerHTML = opts.join('');
  }

  function leerSolFiltros() {
    return {
      q: (document.getElementById('cup-sol-q') || {}).value || '',
      estado: (document.getElementById('cup-sol-estado') || {}).value || '',
      modulo: (document.getElementById('cup-sol-modulo') || {}).value || '',
    };
  }

  function showView(name) {
    vistaActual = name === 'cupones' ? 'cupones' : 'solicitudes';
    document.querySelectorAll('.cup-tab').forEach(function (t) {
      var active = t.getAttribute('data-view') === vistaActual;
      t.classList.toggle('active', active);
      t.classList.toggle('primary', active);
      t.classList.toggle('secondary', !active);
    });
    var panelSol = document.getElementById('panel-cup-solicitudes');
    var panelList = document.getElementById('panel-cup-list');
    var panelForm = document.getElementById('panel-cup-form');
    var panelMas = document.getElementById('panel-cup-masivos');
    if (panelSol) panelSol.style.display = vistaActual === 'solicitudes' ? 'block' : 'none';
    if (panelList) panelList.style.display = vistaActual === 'cupones' ? 'block' : 'none';
    if (vistaActual !== 'cupones') {
      if (panelForm) panelForm.style.display = 'none';
      if (panelMas) panelMas.style.display = 'none';
    }
    if (vistaActual === 'solicitudes') loadSolicitudes();
    else loadListado();
  }

  function paintSolPagination(pag) {
    var container = document.getElementById('pagination-cup-sol');
    if (!container || typeof AdminPagination === 'undefined' || !pag) {
      if (container) container.innerHTML = '';
      return;
    }
    AdminPagination.render(container, {
      currentPage: pag.page ?? solPage,
      totalPages: pag.total_pages ?? 1,
      totalItems: pag.total_items ?? 0,
      perPage: pag.per_page ?? solPerPage,
      allowedPerPage: ADMIN_PER_PAGE_OPTIONS,
      onPageChange: function (p) {
        solPage = p;
        loadSolicitudes();
      },
      onPerPageChange: function (n) {
        solPerPage = n;
        solPage = 1;
        loadSolicitudes();
      },
    });
  }

  function badgeSolEstado(est) {
    if (est === 'aprobada') return '<span style="color:#166534;font-weight:700;">Aprobada</span>';
    if (est === 'rechazada') return '<span style="color:#991b1b;font-weight:700;">Rechazada</span>';
    return '<span style="color:#854d0e;font-weight:700;">Pendiente</span>';
  }

  function loadSolicitudes() {
    var tbody = document.querySelector('#tabla-cup-solicitudes tbody');
    if (!tbody) return;
    tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;">Cargando...</td></tr>';
    var params = new URLSearchParams({
      action: 'solicitudes_listar',
      page: String(solPage),
      per_page: String(solPerPage),
    });
    if (solFiltros.q.trim()) params.set('q', solFiltros.q.trim());
    if (solFiltros.estado) params.set('estado', solFiltros.estado);
    if (solFiltros.modulo) params.set('modulo', solFiltros.modulo);

    fetchJSON(API + '?' + params.toString())
      .then(function (d) {
        if (!d.ok) {
          tbody.innerHTML = adminEmptyRow(7, 'fas fa-circle-exclamation', d.msg || 'Error');
          return;
        }
        if (d.conteos) {
          var cnt = document.getElementById('cup-cnt-sol-pend');
          if (cnt) cnt.textContent = String(d.conteos.pendientes ?? 0);
        }
        var rows = d.data || [];
        solRowsById = {};
        if (!rows.length) {
          tbody.innerHTML = adminEmptyRow(7, 'fas fa-inbox', 'Sin solicitudes.');
          paintSolPagination(d.pagination);
          return;
        }
        tbody.innerHTML = rows.map(function (r) {
          solRowsById[String(r.id_solicitud)] = r;
          var fecha = String(r.fecha_solicitud || '').slice(0, 16).replace('T', ' ');
          var nombre = esc(String(r.usuario_nombre || '').trim() || ('#' + r.id_usuario));
          var email = r.email ? ('<div style="font-size:0.8rem;color:#64748b;">' + esc(r.email) + '</div>') : '';
          var cuponCell = r.cupon_codigo
            ? ('<code>' + esc(r.cupon_codigo) + '</code>')
            : '—';
          var acciones = '';
          var waConsulta = waHref(r, mensajeWaConsulta(r));
          if (r.estado === 'pendiente') {
            acciones += '<button type="button" class="btn small primary btn-sol-aprobar" data-id="' + esc(r.id_solicitud) + '" title="Aprobar y crear cupón">Aprobar</button> ';
            acciones += '<button type="button" class="btn small danger btn-sol-rechazar" data-id="' + esc(r.id_solicitud) + '" title="Rechazar">Rechazar</button> ';
          }
          if (r.estado === 'aprobada' && !r.id_cupon) {
            acciones += '<button type="button" class="btn small primary btn-sol-generar" data-id="' + esc(r.id_solicitud) + '" title="Crear cupón"><i class="fab fa-whatsapp" aria-hidden="true"></i> Crear cupón</button> ';
          }
          if (r.estado === 'aprobada' && r.cupon_codigo) {
            var vLab = r.cupon_tipo === 'monto_fijo'
              ? ('S/ ' + Number(r.cupon_valor || 0).toFixed(2))
              : (Number(r.cupon_valor || 0).toFixed(2) + '%');
            var waCup = waHref(r, mensajeWaCupon(r, r.cupon_codigo, vLab));
            if (waCup) {
              acciones += '<a class="btn small secondary" href="' + esc(waCup) + '" target="_blank" rel="noopener" title="Reenviar WhatsApp"><i class="fab fa-whatsapp" aria-hidden="true"></i></a> ';
            }
          } else if (waConsulta) {
            acciones += '<a class="btn small secondary" href="' + esc(waConsulta) + '" target="_blank" rel="noopener" title="WhatsApp"><i class="fab fa-whatsapp" aria-hidden="true"></i></a> ';
          }
          return (
            '<tr>' +
              '<td style="font-size:0.85rem;white-space:nowrap;">' + esc(fecha) + '</td>' +
              '<td>' + nombre + email + '</td>' +
              '<td>' + esc(r.modulo === 'comunidad' ? 'Comunidad' : 'Directorio') + '</td>' +
              '<td style="max-width:180px;">' + esc(r.mensaje || '—') + '</td>' +
              '<td>' + badgeSolEstado(r.estado) + '</td>' +
              '<td>' + cuponCell + '</td>' +
              '<td class="admin-table__actions" style="white-space:nowrap;">' + acciones + '</td>' +
            '</tr>'
          );
        }).join('');
        paintSolPagination(d.pagination);
      })
      .catch(function () {
        tbody.innerHTML = adminEmptyRow(7, 'fas fa-wifi', 'Error al cargar.');
      });
  }

  function resolverSolicitud(id, estado) {
    var nota = '';
    if (estado === 'rechazada') {
      nota = window.prompt('Motivo del rechazo (opcional):', '') || '';
    }
    var fd = new FormData();
    fd.append('action', 'solicitud_resolver');
    fd.append('id_solicitud', String(id));
    fd.append('estado', estado);
    if (nota) fd.append('nota_admin', nota);
    fetchJSON(API, { method: 'POST', body: fd })
      .then(function (d) {
        showMsg(d.msg || (d.ok ? 'OK' : 'Error'), !!d.ok);
        if (d.ok) loadSolicitudes();
      })
      .catch(function () {
        showMsg('No se pudo resolver la solicitud.', false);
      });
  }

  function abrirGenModal(id) {
    var row = solRowsById[String(id)];
    if (!row) {
      showMsg('Solicitud no encontrada en el listado.', false);
      return;
    }
    document.getElementById('cup-gen-id-solicitud').value = String(id);
    var modulo = row.modulo === 'comunidad' ? 'comunidad' : 'directorio';
    document.getElementById('cup-gen-modulo').value = modulo;
    var sub = document.getElementById('cup-gen-subtitle');
    if (sub) {
      sub.textContent = (row.usuario_nombre || '') + ' · ' + (modulo === 'comunidad' ? 'Comunidad' : 'Directorio');
    }
    var title = document.getElementById('cup-gen-title');
    if (title) {
      title.textContent = row.estado === 'pendiente' ? 'Aprobar y crear cupón' : 'Crear cupón';
    }
    var wrapPlan = document.getElementById('cup-gen-wrap-plan');
    var wrapPeriodo = document.getElementById('cup-gen-wrap-periodo');
    if (wrapPlan) wrapPlan.hidden = modulo === 'comunidad';
    if (wrapPeriodo) wrapPeriodo.hidden = modulo !== 'comunidad';

    cargarOpcionesSolicitud()
      .then(function () {
        fillPlanOpciones();
        document.getElementById('cup-gen-plan').value = '';
        document.getElementById('cup-gen-periodo').value = '';
        var periodoSel = document.getElementById('cup-gen-periodo-sel');
        if (periodoSel) periodoSel.value = '';
        var planOpt = document.getElementById('cup-gen-plan-opcion');
        if (planOpt) planOpt.value = '';
        actualizarPrecioPreview();
        var modal = document.getElementById('cup-gen-modal');
        if (modal) modal.style.display = 'flex';
      })
      .catch(function () {
        showMsg('No se pudieron cargar planes/precios.', false);
      });
  }

  function cerrarGenModal() {
    var modal = document.getElementById('cup-gen-modal');
    if (modal) modal.style.display = 'none';
  }

  document.addEventListener('DOMContentLoaded', function () {
    var filtersRoot = document.querySelector('[data-admin-filters]');
    moduleFilters = (filtersRoot && filtersRoot._adminFiltersInstance)
      ? filtersRoot._adminFiltersInstance
      : (typeof AdminFilters !== 'undefined' ? AdminFilters.init(filtersRoot) : null);

    var solFiltersRoot = document.querySelector('[data-admin-filters-sol]');
    if (solFiltersRoot && typeof AdminFilters !== 'undefined' && !solFiltersRoot._adminFiltersInstance) {
      AdminFilters.init(solFiltersRoot);
    }

    filtros = leerFiltros();
    solFiltros = leerSolFiltros();
    showView('solicitudes');

    document.querySelectorAll('.cup-tab').forEach(function (t) {
      t.addEventListener('click', function () {
        showView(t.getAttribute('data-view'));
      });
    });

    document.getElementById('cup-sol-filtrar')?.addEventListener('click', function () {
      solFiltros = leerSolFiltros();
      solPage = 1;
      loadSolicitudes();
    });
    document.getElementById('cup-sol-limpiar')?.addEventListener('click', function () {
      var q = document.getElementById('cup-sol-q');
      var e = document.getElementById('cup-sol-estado');
      var m = document.getElementById('cup-sol-modulo');
      if (q) q.value = '';
      if (e) e.value = 'pendiente';
      if (m) m.value = '';
      solFiltros = leerSolFiltros();
      solPage = 1;
      loadSolicitudes();
    });

    document.querySelector('#tabla-cup-solicitudes tbody')?.addEventListener('click', function (ev) {
      var ap = ev.target.closest('.btn-sol-aprobar');
      if (ap) {
        abrirGenModal(ap.getAttribute('data-id'));
        return;
      }
      var re = ev.target.closest('.btn-sol-rechazar');
      if (re) {
        if (!confirm('¿Rechazar esta solicitud?')) return;
        resolverSolicitud(re.getAttribute('data-id'), 'rechazada');
        return;
      }
      var gen = ev.target.closest('.btn-sol-generar');
      if (gen) {
        abrirGenModal(gen.getAttribute('data-id'));
      }
    });

    document.getElementById('cup-gen-close')?.addEventListener('click', cerrarGenModal);
    document.querySelector('#cup-gen-modal [data-close-gen]')?.addEventListener('click', cerrarGenModal);
    document.getElementById('cup-gen-plan-opcion')?.addEventListener('change', function () {
      var val = String(this.value || '');
      var parts = val.split('|');
      document.getElementById('cup-gen-plan').value = parts[0] || '';
      document.getElementById('cup-gen-periodo').value = parts[1] || '';
      actualizarPrecioPreview();
    });
    document.getElementById('cup-gen-periodo-sel')?.addEventListener('change', function () {
      document.getElementById('cup-gen-periodo').value = String(this.value || '');
      actualizarPrecioPreview();
    });
    document.getElementById('form-cup-gen')?.addEventListener('submit', function (e) {
      e.preventDefault();
      var id = document.getElementById('cup-gen-id-solicitud').value;
      var modulo = document.getElementById('cup-gen-modulo').value;
      var periodo = document.getElementById('cup-gen-periodo').value;
      var idPlan = document.getElementById('cup-gen-plan').value;
      if (modulo === 'comunidad') {
        if (!periodo) {
          showMsg('Selecciona el periodo de Comunidad.', false);
          return;
        }
      } else {
        if (!idPlan || !periodo) {
          showMsg('Selecciona el plan del directorio.', false);
          return;
        }
      }
      var fd = new FormData();
      fd.append('action', 'solicitud_aprobar_generar');
      fd.append('id_solicitud', id);
      fd.append('periodo', periodo);
      if (modulo !== 'comunidad') fd.append('id_plan', idPlan);
      fetchJSON(API, { method: 'POST', body: fd })
        .then(function (d) {
          if (!d.ok) {
            showMsg(d.msg || 'No se pudo generar', false);
            return;
          }
          showMsg((d.msg || 'Cupón creado') + (d.cupon ? (': ' + d.cupon.codigo) : ''), true);
          cerrarGenModal();
          loadSolicitudes();
          var row = solRowsById[String(id)] || {};
          var tel = soloDigitos(d.whatsapp || d.telefono || row.whatsapp || row.telefono);
          if (tel.length === 9) tel = '51' + tel;
          var texto = d.mensaje_wa || '';
          if (tel && texto) {
            window.open('https://wa.me/' + tel + '?text=' + encodeURIComponent(texto), '_blank', 'noopener');
          } else if (!tel) {
            showMsg('Cupón creado, pero el usuario no tiene WhatsApp/teléfono registrado. Código: ' + (d.cupon && d.cupon.codigo ? d.cupon.codigo : ''), true);
          }
        })
        .catch(function () {
          showMsg('Error al generar cupón', false);
        });
    });

    document.getElementById('cup-btn-filtrar')?.addEventListener('click', function () {
      filtros = leerFiltros();
      page = 1;
      loadListado();
      moduleFilters?.refreshBadge();
    });
    document.getElementById('cup-btn-limpiar')?.addEventListener('click', function () {
      var b = document.getElementById('cup-busqueda');
      var e = document.getElementById('cup-f-estado');
      var t = document.getElementById('cup-f-tipo');
      var m = document.getElementById('cup-f-modulo');
      if (b) b.value = '';
      if (e) e.value = '';
      if (t) t.value = '';
      if (m) m.value = '';
      filtros = leerFiltros();
      page = 1;
      loadListado();
      moduleFilters?.refreshBadge();
    });

    document.querySelectorAll('#tabla-cupones th.sortable').forEach(function (th) {
      th.addEventListener('click', function () {
        var col = th.dataset.sort;
        if (!col) return;
        if (ordenActual.col === col) {
          ordenActual.dir = ordenActual.dir === 'ASC' ? 'DESC' : 'ASC';
        } else {
          ordenActual.col = col;
          ordenActual.dir = 'ASC';
        }
        page = 1;
        loadListado();
      });
    });

    document.getElementById('btn-nuevo-cupon')?.addEventListener('click', function () {
      showView('cupones');
      resetForm();
      mostrarFormulario(true);
    });
    document.getElementById('btn-cancel-cup')?.addEventListener('click', function () {
      mostrarFormulario(false);
    });

    document.getElementById('cup-btn-regen')?.addEventListener('click', function () {
      fetchJSON(API + '?action=generar_codigo')
        .then(function (d) {
          if (d.ok && d.codigo) {
            document.getElementById('cup-codigo').value = d.codigo;
          }
        })
        .catch(function () {});
    });

    document.getElementById('cup-codigo')?.addEventListener('input', function (e) {
      e.target.value = String(e.target.value || '').replace(/[^A-Za-z0-9]/g, '').toUpperCase().slice(0, 6);
    });

    form?.addEventListener('submit', function (e) {
      e.preventDefault();
      var fd = new FormData(form);
      fd.append('action', 'guardar');
      fetchJSON(API, { method: 'POST', body: fd })
        .then(function (d) {
          if (!d.ok) {
            showMsg(d.msg || 'No se pudo guardar', false);
            return;
          }
          showMsg(d.msg || 'Cupón guardado', true);
          mostrarFormulario(false);
          loadListado();
        })
        .catch(function () {
          showMsg('Error al guardar', false);
        });
    });

    document.querySelector('#tabla-cupones tbody')?.addEventListener('click', function (ev) {
      var waBtn = ev.target.closest('.btn-wa-cup');
      if (waBtn) {
        var codigo = waBtn.getAttribute('data-codigo') || '';
        var valor = waBtn.getAttribute('data-valor') || '';
        var modulo = waBtn.getAttribute('data-modulo') || 'directorio';
        var texto = mensajeWaCupon({ modulo: modulo }, codigo, valor);
        pedirNumeroWhatsappYEnviar(texto);
        return;
      }
      var hist = ev.target.closest('.btn-hist-cup');
      if (hist) {
        abrirHistorial(hist.getAttribute('data-id'), hist.getAttribute('data-codigo'));
        return;
      }
      var edit = ev.target.closest('.btn-edit-cup');
      if (edit) {
        editar(edit.getAttribute('data-id'));
        return;
      }
      var del = ev.target.closest('.btn-del-cup');
      if (del) {
        if (!confirm('¿Eliminar este cupón?')) return;
        var fd = new FormData();
        fd.append('action', 'eliminar');
        fd.append('id_cupon', del.getAttribute('data-id'));
        fetchJSON(API, { method: 'POST', body: fd })
          .then(function (d) {
            showMsg(d.msg || (d.ok ? 'Eliminado' : 'Error'), !!d.ok);
            if (d.ok) loadListado();
          })
          .catch(function () {
            showMsg('Error al eliminar', false);
          });
      }
    });

    document.getElementById('cup-hist-close')?.addEventListener('click', cerrarHistorial);
    document.querySelector('#cup-hist-modal [data-close]')?.addEventListener('click', cerrarHistorial);
    document.addEventListener('keydown', function (ev) {
      if (ev.key === 'Escape') {
        cerrarHistorial();
        cerrarGenModal();
      }
    });

    document.getElementById('btn-cupones-masivos')?.addEventListener('click', function () {
      showView('cupones');
      openMasivos(true);
    });
    document.getElementById('btn-cancel-masivos')?.addEventListener('click', function () {
      openMasivos(false);
    });

    document.getElementById('form-cupones-masivos')?.addEventListener('submit', function (e) {
      e.preventDefault();
      var fd = new FormData(e.target);
      fd.append('action', 'crear_masivos');
      fetchJSON(API, { method: 'POST', body: fd })
        .then(function (d) {
          if (!d.ok) {
            showMsg(d.msg || 'No se pudieron crear', false);
            return;
          }
          showMsg((d.msg || 'Cupones creados') + (d.lote ? (' — lote ' + d.lote) : ''), true);
          openMasivos(false);
          e.target.reset();
          document.getElementById('mas-cantidad').value = '10';
          document.getElementById('mas-valor').value = '10';
          document.getElementById('mas-usos-max').value = '1';
          loadListado();
        })
        .catch(function () {
          showMsg('Error al crear cupones masivos', false);
        });
    });
  });
})();
