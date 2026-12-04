(function () {
  'use strict';

  var API = (typeof adminModuleUrl === 'function')
    ? adminModuleUrl('models/ventas_model.php')
    : 'models/ventas_model.php';

  var page = 1;
  var perPage = 15;
  var ordenActual = { col: 'fecha_emision', dir: 'DESC' };
  var filtros = {};
  var items = [];
  var PER_PAGE_OPTIONS = [15, 25, 50, 100];
  var clientSearchTimer = null;
  var productSearchTimer = null;
  var editingItemIndex = -1;
  /** @type {'cpe'|'interna'} */
  var ambito = 'cpe';

  function esc(s) {
    if (typeof escapeHtml === 'function') return escapeHtml(s);
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
    });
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
        } catch (e) {
          console.error(text);
          throw new Error('Respuesta inválida del servidor');
        }
      });
    });
  }

  function msg(text, ok) {
    var el = document.getElementById('ventas-msg');
    if (!el) return;
    el.style.display = 'block';
    el.textContent = text;
    el.className = 'admin-message ' + (ok ? 'success' : 'error');
  }

  function money(n) {
    return Number(n || 0).toFixed(2);
  }

  function calcLine(cant, precio, afect) {
    cant = Math.max(0.0001, Number(cant) || 0);
    precio = Math.max(0, Number(precio) || 0);
    afect = String(afect || '10');
    if (afect === '10') {
      var valor = Math.round((precio / 1.18) * 1e6) / 1e6;
      var totalValor = Math.round(valor * cant * 100) / 100;
      var totalIgv = Math.round(totalValor * 0.18 * 100) / 100;
      return {
        total_item: Math.round((totalValor + totalIgv) * 100) / 100,
        total_igv: totalIgv,
        total_valor: totalValor,
      };
    }
    var t = Math.round(precio * cant * 100) / 100;
    return { total_item: t, total_igv: 0, total_valor: t };
  }

  function labelTipo(t) {
    return ({ nota_venta: 'Nota de venta', factura: 'Factura', boleta: 'Boleta' })[t] || t;
  }

  function labelAfect(c) {
    return ({ '10': 'Gravado', '20': 'Exonerado', '30': 'Inafecto' })[c] || c;
  }

  function badgeSunat(estado) {
    var e = String(estado || 'pendiente').toLowerCase();
    var label = e.replace(/_/g, ' ');
    if (label.length > 0) {
      label = label.charAt(0).toUpperCase() + label.slice(1);
    }
    return '<span class="badge-sunat ' + esc(e) + '">' + esc(label) + '</span>';
  }

  function showListado() {
    document.getElementById('panel-listado').style.display = '';
    document.getElementById('panel-form').style.display = 'none';
  }

  function showForm() {
    document.getElementById('panel-listado').style.display = '';
    var panelForm = document.getElementById('panel-form');
    panelForm.style.display = '';
    var title = document.getElementById('form-title');
    if (title) {
      title.textContent = ambito === 'interna' ? 'Nueva venta interna' : 'Nuevo comprobante';
    }
    setTimeout(function () { panelForm.scrollIntoView({ behavior: 'smooth', block: 'start' }); }, 50);
  }

  function tiposPermitidos() {
    return ambito === 'interna' ? ['nota_venta'] : ['factura', 'boleta'];
  }

  function aplicarAmbitoUI() {
    document.body.classList.toggle('ventas-ambito-interna', ambito === 'interna');
    document.body.classList.toggle('ventas-ambito-cpe', ambito === 'cpe');

    document.querySelectorAll('.ventas-tab').forEach(function (btn) {
      var active = btn.getAttribute('data-ambito') === ambito;
      btn.classList.toggle('active', active);
      btn.setAttribute('aria-selected', active ? 'true' : 'false');
    });

    var sub = document.getElementById('ventas-subtitle');
    var listTitle = document.getElementById('listado-title');
    var btnLabel = document.getElementById('btn-nuevo-label');
    var tipoHint = document.getElementById('v-tipo-hint');
    if (ambito === 'interna') {
      if (sub) sub.textContent = 'Notas de venta internas (sin envío a SUNAT). Series del establecimiento (Establecimientos → Series).';
      if (listTitle) listTitle.textContent = 'Ventas internas';
      if (btnLabel) btnLabel.textContent = 'Nueva venta interna';
      if (tipoHint) tipoHint.textContent = 'Solo nota de venta con series en este establecimiento.';
    } else {
      if (sub) sub.textContent = 'Boletas y facturas electrónicas. Las series se toman del establecimiento (Establecimientos → Series).';
      if (listTitle) listTitle.textContent = 'Comprobantes de pago';
      if (btnLabel) btnLabel.textContent = 'Nuevo comprobante';
      if (tipoHint) tipoHint.textContent = 'Solo boleta o factura con series en este establecimiento.';
    }

    var fTipo = document.getElementById('f-tipo');
    if (fTipo) {
      if (ambito === 'interna') {
        fTipo.innerHTML = '<option value="nota_venta">Nota de venta</option>';
        fTipo.value = 'nota_venta';
      } else {
        fTipo.innerHTML = '<option value="">Todos</option>'
          + '<option value="factura">Factura</option>'
          + '<option value="boleta">Boleta</option>';
        fTipo.value = '';
      }
    }
    var fSunat = document.getElementById('f-sunat');
    if (fSunat) fSunat.value = '';
  }

  function setAmbito(next) {
    if (next !== 'cpe' && next !== 'interna') return;
    if (ambito === next) return;
    ambito = next;
    aplicarAmbitoUI();
    filtros = {};
    page = 1;
    showListado();
    cargarListado(1);
  }

  function paintPagination(meta) {
    var container = document.getElementById('pagination-container');
    if (!container || typeof AdminPagination === 'undefined') return;
    AdminPagination.render(container, {
      currentPage: meta.page || meta.current || 1,
      totalPages: meta.total_pages || meta.pages || 1,
      totalItems: meta.total_items || meta.total || 0,
      perPage: meta.per_page || meta.limit || perPage,
      allowedPerPage: PER_PAGE_OPTIONS,
      onPageChange: function (p) {
        page = p;
        cargarListado(p);
      },
      onPerPageChange: function (n) {
        perPage = n;
        page = 1;
        cargarListado(1);
      },
    });
  }

  function actualizarIconosOrden() {
    document.querySelectorAll('#tabla-ventas th.sortable').forEach(function (th) {
      th.classList.remove('asc', 'desc');
      if (th.dataset.sort === ordenActual.col) {
        th.classList.add(ordenActual.dir.toLowerCase());
      }
    });
  }

  async function cargarListado(pagina) {
    page = pagina || 1;
    var cols = ambito === 'interna' ? 6 : 7;
    var emptyMsg = ambito === 'interna' ? 'Sin ventas internas' : 'Sin comprobantes';
    var tbody = document.querySelector('#tabla-ventas tbody');
    tbody.innerHTML = '<tr><td colspan="' + cols + '" align="center">Cargando...</td></tr>';

    var params = new URLSearchParams();
    params.set('action', 'listar');
    params.set('page', String(page));
    params.set('per_page', String(perPage));
    params.set('sort', ordenActual.col);
    params.set('dir', ordenActual.dir);
    params.set('ambito', ambito);
    Object.keys(filtros).forEach(function (k) {
      if (filtros[k]) params.set(k, filtros[k]);
    });
    // En internas no filtrar por SUNAT ni tipo manual
    if (ambito === 'interna') {
      params.delete('sunat_estado');
      params.delete('tipo_documento');
    }

    try {
      var res = await fetchJSON(API + '?' + params.toString());
      if (!res.ok) throw new Error(res.msg || 'Error al listar');
      var rows = res.data || [];
      if (!rows.length) {
        tbody.innerHTML = (typeof AdminEmptyState !== 'undefined')
          ? AdminEmptyState.tableRow(cols, { icon: 'fa-file-invoice', message: emptyMsg })
          : '<tr><td colspan="' + cols + '" align="center">' + esc(emptyMsg) + '</td></tr>';
        paintPagination(res.pagination || {});
        return;
      }

      tbody.innerHTML = rows.map(function (r) {
        var folio = esc(r.serie) + '-' + String(r.numero).padStart(4, '0');
        var saldo = Number(r.saldo_pendiente || 0);
        var acciones = [];
        if (r.link_pdf) {
          acciones.push('<a class="btn small secondary" href="' + esc(r.link_pdf) + '" target="_blank" rel="noopener">PDF</a>');
        }
        if (r.link_xml) {
          acciones.push('<a class="btn small secondary" href="' + esc(r.link_xml) + '" target="_blank" rel="noopener">XML</a>');
        }
        if (r.link_cdr) {
          acciones.push('<a class="btn small secondary" href="' + esc(r.link_cdr) + '" target="_blank" rel="noopener">CDR</a>');
        }
        var esCpe = (r.tipo_documento === 'factura' || r.tipo_documento === 'boleta');
        var puedeSunat = esCpe
          && r.estado !== 'anulado'
          && r.sunat_estado !== 'aceptado';
        if (puedeSunat) {
          acciones.push(
            '<button type="button" class="btn small primary btn-enviar-sunat" data-id="' + esc(r.id_venta) + '">'
            + '<i class="fas fa-cloud-upload-alt"></i> SUNAT</button>'
          );
        }
        if (esCpe && r.external_id) {
          acciones.push(
            '<button type="button" class="btn small secondary btn-consultar-estado" data-id="' + esc(r.id_venta) + '" title="Consultar estado vía Facturador PRO">'
            + '<i class="fas fa-sync-alt"></i> Estado</button>'
          );
        }
        if (r.estado !== 'anulado' && !(r.external_id && (r.sunat_estado === 'aceptado' || r.sunat_estado === 'enviado'))) {
          acciones.push(
            '<button type="button" class="btn small secondary btn-anular" data-id="' + esc(r.id_venta) + '">Anular</button>'
          );
        }
        var sunatTd = ambito === 'interna'
          ? ''
          : '<td class="col-sunat">' + badgeSunat(r.sunat_estado) + '</td>';
        return '<tr>'
          + '<td><strong>' + folio + '</strong><br><small>' + esc(r.fecha_emision) + '</small></td>'
          + '<td>' + esc(r.cliente_razon_social) + '<br><small>' + esc(r.cliente_numero_doc) + '</small></td>'
          + '<td>' + esc(labelTipo(r.tipo_documento)) + '</td>'
          + sunatTd
          + '<td>S/ ' + money(r.total) + '</td>'
          + '<td class="' + (saldo > 0 ? 'ventas-saldo' : '') + '">S/ ' + money(saldo) + '</td>'
          + '<td class="ventas-acciones"><div class="ventas-acciones__btns">' + acciones.join('') + '</div></td>'
          + '</tr>';
      }).join('');
      paintPagination(res.pagination || {});
      actualizarIconosOrden();
    } catch (e) {
      tbody.innerHTML = '<tr><td colspan="' + cols + '" align="center">' + esc(e.message) + '</td></tr>';
      msg(e.message, false);
    }
  }

  async function cargarTiposDocumento() {
    var selTipo = document.getElementById('v-tipo');
    var selSerie = document.getElementById('v-serie');
    selTipo.innerHTML = '<option value="">Cargando...</option>';
    selTipo.disabled = true;
    selSerie.innerHTML = '<option value="">—</option>';
    selSerie.disabled = true;
    try {
      var url = API + '?action=tipos_documento';
      if (window.VENTAS_ID_ESTABLECIMIENTO) {
        url += '&id_establecimiento=' + encodeURIComponent(String(window.VENTAS_ID_ESTABLECIMIENTO));
      }
      var res = await fetchJSON(url);
      var allowed = tiposPermitidos();
      var rows = (res.data || []).filter(function (t) {
        return allowed.indexOf(t.tipo_documento) !== -1;
      });
      if (!rows.length) {
        selTipo.innerHTML = '<option value="">Sin tipos con series</option>';
        selTipo.disabled = true;
        msg(
          ambito === 'interna'
            ? 'Este establecimiento no tiene series de Nota de venta (NV). Agréguelas en Establecimientos → Series.'
            : 'Este establecimiento no tiene series de Factura o Boleta (FA/BO). Agréguelas en Establecimientos → Series.',
          false
        );
        return;
      }
      selTipo.innerHTML = rows.map(function (t) {
        var texto = t.descripcion || t.label || t.tipo_documento;
        return '<option value="' + esc(t.tipo_documento) + '">' + esc(texto) + '</option>';
      }).join('');
      selTipo.disabled = false;
      if (selTipo.value === 'factura') {
        document.getElementById('v-cli-tipo').value = '6';
      }
      await cargarSeries();
    } catch (e) {
      selTipo.innerHTML = '<option value="">Error</option>';
      selTipo.disabled = true;
      msg(e.message, false);
    }
  }

  async function cargarSeries() {
    var tipo = document.getElementById('v-tipo').value;
    var sel = document.getElementById('v-serie');
    if (!tipo) {
      sel.innerHTML = '<option value="">Sin tipo seleccionado</option>';
      sel.disabled = true;
      return;
    }
    sel.innerHTML = '<option value="">Cargando...</option>';
    sel.disabled = true;
    try {
      var url = API + '?action=series&tipo_documento=' + encodeURIComponent(tipo);
      if (window.VENTAS_ID_ESTABLECIMIENTO) {
        url += '&id_establecimiento=' + encodeURIComponent(String(window.VENTAS_ID_ESTABLECIMIENTO));
      }
      var res = await fetchJSON(url);
      var rows = (res.data || []);
      if (!rows.length) {
        sel.innerHTML = '<option value="">Sin series en este establecimiento</option>';
        sel.disabled = true;
        if (res.msg) msg(res.msg, false);
        else {
          msg(
            'No hay series de este tipo para el establecimiento actual. Agréguelas en Establecimientos → Series (NV, FA o BO).',
            false
          );
        }
        return;
      }
      sel.innerHTML = rows.map(function (s) {
        return '<option value="' + esc(s.serie) + '">'
          + esc(s.serie) + ' (sig. ' + Number(s.correlativo || 1) + ')</option>';
      }).join('');
      sel.disabled = false;
    } catch (e) {
      sel.innerHTML = '<option value="">Error al cargar series</option>';
      sel.disabled = true;
      msg(e.message, false);
    }
  }

  function resetForm() {
    items = [];
    editingItemIndex = -1;
    limpiarClienteSeleccionado();
    document.getElementById('v-obs').value = '';
    var hoy = new Date();
    var ymd = hoy.toISOString().slice(0, 10);
    document.getElementById('v-fecha-emision').value = ymd;
    document.getElementById('v-fecha-venc').value = ymd;
    document.getElementById('v-condicion').value = 'contado';
    toggleMetodoPago();
    renderItems();
    // No usar form.reset(): borra opciones dinámicas de tipo/serie
    cargarTiposDocumento();
  }

  function limpiarClienteSeleccionado() {
    document.getElementById('v-id-cliente').value = '';
    document.getElementById('v-cliente-q').value = '';
    document.getElementById('v-cli-num').value = '';
    document.getElementById('v-cli-razon').value = '';
    document.getElementById('v-cli-dir').value = '';
    document.getElementById('v-cli-email').value = '';
    document.getElementById('v-cli-tipo').value = '1';
    var wrap = document.getElementById('wrap-cli-dir');
    if (wrap) wrap.hidden = true;
    var box = document.getElementById('v-cliente-suggest');
    if (box) box.style.display = 'none';
  }

  function aplicarCliente(c, tipoDoc) {
    if (!c) return;
    var doc = String(c.dni_ruc || '');
    var tipo = tipoDoc || (doc.length === 11 ? '6' : '1');
    document.getElementById('v-id-cliente').value = c.id_cliente || '';
    document.getElementById('v-cli-num').value = doc;
    document.getElementById('v-cli-razon').value = c.nombres_razon || '';
    document.getElementById('v-cli-email').value = c.email || '';
    document.getElementById('v-cli-tipo').value = tipo;
    document.getElementById('v-cli-dir').value = c.direccion_frecuente || c.direccion || '';
    document.getElementById('v-cliente-q').value = (c.nombres_razon || '') + ' (' + doc + ')';
    var wrap = document.getElementById('wrap-cli-dir');
    if (wrap) wrap.hidden = false;
    var box = document.getElementById('v-cliente-suggest');
    if (box) box.style.display = 'none';
  }

  function toggleMetodoPago() {
    var contado = document.getElementById('v-condicion').value === 'contado';
    document.getElementById('wrap-metodo-pago').style.display = contado ? '' : 'none';
  }

  function renderItems() {
    var empty = document.getElementById('ventas-items-empty');
    var wrap = document.getElementById('wrap-items-table');
    var tbody = document.querySelector('#tabla-items tbody');
    var grav = 0;
    var igv = 0;
    var total = 0;

    if (!items.length) {
      empty.style.display = '';
      wrap.style.display = 'none';
      document.getElementById('tot-grav').textContent = '0.00';
      document.getElementById('tot-igv').textContent = '0.00';
      document.getElementById('tot-total').textContent = '0.00';
      return;
    }

    empty.style.display = 'none';
    wrap.style.display = '';
    tbody.innerHTML = items.map(function (it, idx) {
      var c = calcLine(it.cantidad, it.precio_unitario, it.codigo_tipo_afectacion_igv);
      if (it.codigo_tipo_afectacion_igv === '10') {
        grav += c.total_valor;
        igv += c.total_igv;
      }
      total += c.total_item;
      return '<tr>'
        + '<td>' + esc(it.descripcion) + '<br><small>' + esc(it.codigo_interno || '') + ' · ' + esc(it.unidad_medida || 'NIU') + '</small></td>'
        + '<td>' + esc(it.cantidad) + '</td>'
        + '<td>S/ ' + money(it.precio_unitario) + '</td>'
        + '<td>' + esc(labelAfect(it.codigo_tipo_afectacion_igv)) + '</td>'
        + '<td>S/ ' + money(c.total_item) + '</td>'
        + '<td><button type="button" class="btn small secondary btn-rm-item" data-idx="' + idx + '"><i class="fas fa-trash"></i></button></td>'
        + '</tr>';
    }).join('');

    document.getElementById('tot-grav').textContent = money(grav);
    document.getElementById('tot-igv').textContent = money(igv);
    document.getElementById('tot-total').textContent = money(total);
  }

  function openItemModal() {
    editingItemIndex = -1;
    document.getElementById('item-q').value = '';
    document.getElementById('item-cant').value = '1';
    document.getElementById('item-precio').value = '0';
    document.getElementById('item-afect').value = '10';
    document.getElementById('item-id-producto').value = '';
    document.getElementById('item-codigo').value = '';
    document.getElementById('item-desc').value = '';
    document.getElementById('item-unidad').value = 'NIU';
    document.getElementById('item-suggest').style.display = 'none';
    document.getElementById('modal-item').style.display = 'flex';
    setTimeout(function () { document.getElementById('item-q').focus(); }, 50);
  }

  function closeItemModal() {
    document.getElementById('modal-item').style.display = 'none';
  }

  function seleccionarProducto(p) {
    document.getElementById('item-id-producto').value = p.id_producto;
    document.getElementById('item-codigo').value = p.id_interno || '';
    document.getElementById('item-desc').value = p.nombre || '';
    document.getElementById('item-unidad').value = (p.unidad_simbolo || 'NIU').toUpperCase();
    document.getElementById('item-precio').value = money(p.precio || 0);
    document.getElementById('item-q').value = (p.id_interno ? p.id_interno + ' - ' : '') + (p.nombre || '');
    document.getElementById('item-suggest').style.display = 'none';
  }

  async function buscarProductos(q) {
    var box = document.getElementById('item-suggest');
    if (!q || q.length < 1) {
      box.style.display = 'none';
      return;
    }
    try {
      var res = await fetchJSON(API + '?action=buscar_productos&q=' + encodeURIComponent(q));
      var rows = res.data || [];
      if (!rows.length) {
        box.innerHTML = '<div style="padding:8px 12px;color:#64748b;">Sin resultados</div>';
        box.style.display = 'block';
        return;
      }
      box.innerHTML = rows.map(function (p, i) {
        return '<button type="button" data-pi="' + i + '">'
          + esc((p.id_interno ? p.id_interno + ' - ' : '') + p.nombre)
          + ' <small>S/ ' + money(p.precio) + '</small></button>';
      }).join('');
      box.style.display = 'block';
      box._rows = rows;
      box.querySelectorAll('button').forEach(function (btn) {
        btn.addEventListener('click', function () {
          seleccionarProducto(box._rows[Number(btn.dataset.pi)]);
        });
      });
    } catch (e) {
      box.style.display = 'none';
    }
  }

  async function buscarClientes(q) {
    var box = document.getElementById('v-cliente-suggest');
    if (!q || q.length < 2) {
      box.style.display = 'none';
      return;
    }
    try {
      var res = await fetchJSON(API + '?action=buscar_clientes&q=' + encodeURIComponent(q));
      var rows = res.data || [];
      if (!rows.length) {
        box.innerHTML = '<div style="padding:8px 12px;color:#64748b;">Sin resultados. Use + para crear.</div>';
        box.style.display = 'block';
        return;
      }
      box.innerHTML = rows.map(function (c, i) {
        return '<button type="button" data-ci="' + i + '">'
          + esc(c.nombres_razon) + ' <small>' + esc(c.dni_ruc) + '</small></button>';
      }).join('');
      box.style.display = 'block';
      box._rows = rows;
      box.querySelectorAll('button').forEach(function (btn) {
        btn.addEventListener('click', function () {
          aplicarCliente(box._rows[Number(btn.dataset.ci)]);
        });
      });
    } catch (e) {
      box.style.display = 'none';
    }
  }

  function openClienteModal() {
    var modal = document.getElementById('modal-cliente');
    document.getElementById('mc-tipo').value =
      document.getElementById('v-tipo').value === 'factura' ? '6' : '1';
    document.getElementById('mc-num').value = '';
    document.getElementById('mc-razon').value = '';
    document.getElementById('mc-dir').value = '';
    document.getElementById('mc-email').value = '';
    document.getElementById('mc-celular').value = '';
    syncMcConsultarBtn();
    modal.style.display = 'flex';
    setTimeout(function () { document.getElementById('mc-num').focus(); }, 50);
  }

  function closeClienteModal() {
    document.getElementById('modal-cliente').style.display = 'none';
  }

  function syncMcConsultarBtn() {
    var tipo = document.getElementById('mc-tipo').value;
    var btn = document.getElementById('mc-btn-consultar');
    var can = tipo === '1' || tipo === '6';
    btn.disabled = !can;
    btn.title = can
      ? (tipo === '6' ? 'Consultar RUC' : 'Consultar DNI')
      : 'Solo disponible para DNI o RUC';
  }

  async function consultarDocumentoCliente() {
    var tipo = document.getElementById('mc-tipo').value;
    var num = String(document.getElementById('mc-num').value || '').replace(/\D+/g, '');
    var btn = document.getElementById('mc-btn-consultar');
    if (tipo !== '1' && tipo !== '6') {
      msg('La consulta solo aplica a DNI o RUC.', false);
      return;
    }
    if (tipo === '1' && num.length !== 8) {
      msg('Ingrese un DNI de 8 dígitos.', false);
      return;
    }
    if (tipo === '6' && num.length !== 11) {
      msg('Ingrese un RUC de 11 dígitos.', false);
      return;
    }
    var label = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin" aria-hidden="true"></i>';
    try {
      var url = tipo === '6'
        ? '/includes/api_ruc.php?ruc=' + encodeURIComponent(num)
        : '/includes/api_dni.php?dni=' + encodeURIComponent(num);
      var resp = await fetch(url, { credentials: 'same-origin' });
      var res = await resp.json();
      if (!res.success || !res.data) {
        msg(res.message || res.msg || 'No se encontró el documento.', false);
        return;
      }
      var d = res.data;
      document.getElementById('mc-num').value = num;
      if (tipo === '6') {
        var razon = d.nombre_o_razon_social || d.razon_social || d.nombre || '';
        var dir = d.direccion_completa || d.direccion || '';
        if (razon) document.getElementById('mc-razon').value = String(razon).trim();
        if (dir) document.getElementById('mc-dir').value = String(dir).trim();
      } else {
        var nombre = d.nombre_completo
          || [d.nombres, d.apellido_paterno, d.apellido_materno].filter(Boolean).join(' ');
        if (nombre) document.getElementById('mc-razon').value = String(nombre).trim();
      }
      msg('Datos cargados. Revise y guarde el cliente.', true);
    } catch (e) {
      msg('Error al consultar el documento.', false);
    } finally {
      btn.disabled = false;
      btn.innerHTML = label;
      syncMcConsultarBtn();
    }
  }

  async function enviarSunat(id) {
    if (!confirm('¿Enviar este comprobante a SUNAT vía Facturador PRO?')) return;
    var fd = new FormData();
    fd.append('action', 'enviar_sunat');
    fd.append('id_venta', String(id));
    try {
      var res = await fetchJSON(API, { method: 'POST', body: fd });
      msg(res.msg || (res.ok ? 'Enviado' : 'Error'), !!res.ok);
      if (res.ok) cargarListado(page);
    } catch (e) {
      msg(e.message, false);
    }
  }

  async function consultarEstado(id) {
    var fd = new FormData();
    fd.append('action', 'consultar_estado');
    fd.append('id_venta', String(id));
    try {
      var res = await fetchJSON(API, { method: 'POST', body: fd });
      msg(res.msg || (res.ok ? 'Estado actualizado' : 'Error'), !!res.ok);
      if (res.ok) cargarListado(page);
    } catch (e) {
      msg(e.message, false);
    }
  }

  async function anularVenta(id) {
    if (!confirm('¿Anular esta venta localmente?')) return;
    var fd = new FormData();
    fd.append('action', 'anular');
    fd.append('id_venta', String(id));
    try {
      var res = await fetchJSON(API, { method: 'POST', body: fd });
      msg(res.msg || (res.ok ? 'Anulada' : 'Error'), !!res.ok);
      if (res.ok) cargarListado(page);
    } catch (e) {
      msg(e.message, false);
    }
  }

  // Events
  document.querySelectorAll('.ventas-tab').forEach(function (btn) {
    btn.addEventListener('click', function () {
      setAmbito(btn.getAttribute('data-ambito') || 'cpe');
    });
  });

  document.getElementById('btn-nuevo').addEventListener('click', function () {
    resetForm();
    showForm();
  });
  document.getElementById('btn-cancelar').addEventListener('click', function () {
    showListado();
    document.getElementById('panel-listado').scrollIntoView({ behavior: 'smooth', block: 'start' });
  });

  document.getElementById('btn-filtrar').addEventListener('click', function () {
    filtros = {
      q: document.getElementById('f-q').value.trim(),
      tipo_documento: ambito === 'cpe' ? document.getElementById('f-tipo').value : '',
      estado: document.getElementById('f-estado').value,
      sunat_estado: ambito === 'cpe' ? document.getElementById('f-sunat').value : '',
      fecha_inicio: document.getElementById('f-fecha-ini').value,
      fecha_fin: document.getElementById('f-fecha-fin').value,
    };
    cargarListado(1);
  });
  document.getElementById('btn-limpiar').addEventListener('click', function () {
    document.getElementById('f-q').value = '';
    document.getElementById('f-estado').value = '';
    document.getElementById('f-fecha-ini').value = '';
    document.getElementById('f-fecha-fin').value = '';
    if (ambito === 'cpe') {
      document.getElementById('f-tipo').value = '';
      document.getElementById('f-sunat').value = '';
    }
    filtros = {};
    cargarListado(1);
  });

  document.querySelectorAll('#tabla-ventas th.sortable').forEach(function (th) {
    th.addEventListener('click', function () {
      var col = th.dataset.sort;
      if (ordenActual.col === col) {
        ordenActual.dir = ordenActual.dir === 'ASC' ? 'DESC' : 'ASC';
      } else {
        ordenActual.col = col;
        ordenActual.dir = 'DESC';
      }
      cargarListado(1);
    });
  });

  document.querySelector('#tabla-ventas tbody').addEventListener('click', function (ev) {
    var btn = ev.target.closest('.btn-enviar-sunat');
    if (btn) {
      enviarSunat(btn.dataset.id);
      return;
    }
    btn = ev.target.closest('.btn-consultar-estado');
    if (btn) {
      consultarEstado(btn.dataset.id);
      return;
    }
    btn = ev.target.closest('.btn-anular');
    if (btn) anularVenta(btn.dataset.id);
  });

  document.getElementById('v-tipo').addEventListener('change', function () {
    cargarSeries();
    var tipo = document.getElementById('v-tipo').value;
    if (tipo === 'factura') {
      document.getElementById('v-cli-tipo').value = '6';
    }
  });
  document.getElementById('v-condicion').addEventListener('change', toggleMetodoPago);

  document.getElementById('v-cliente-q').addEventListener('input', function () {
    // Al editar la búsqueda se invalida la selección previa
    document.getElementById('v-id-cliente').value = '';
    document.getElementById('v-cli-num').value = '';
    document.getElementById('v-cli-razon').value = '';
    document.getElementById('v-cli-email').value = '';
    document.getElementById('v-cli-dir').value = '';
    var wrap = document.getElementById('wrap-cli-dir');
    if (wrap) wrap.hidden = true;
    clearTimeout(clientSearchTimer);
    var q = this.value.trim();
    clientSearchTimer = setTimeout(function () { buscarClientes(q); }, 280);
  });

  document.getElementById('btn-nuevo-cliente').addEventListener('click', openClienteModal);
  document.getElementById('modal-cliente-close').addEventListener('click', closeClienteModal);
  document.getElementById('modal-cliente-cancel').addEventListener('click', closeClienteModal);
  document.getElementById('mc-tipo').addEventListener('change', syncMcConsultarBtn);
  document.getElementById('mc-btn-consultar').addEventListener('click', consultarDocumentoCliente);
  document.getElementById('modal-cliente-guardar').addEventListener('click', async function () {
    var tipo = document.getElementById('mc-tipo').value;
    var doc = String(document.getElementById('mc-num').value || '').replace(/\D+/g, '');
    var nombre = document.getElementById('mc-razon').value.trim();
    if (!doc || !nombre) {
      msg('Documento y nombre del cliente son obligatorios.', false);
      return;
    }
    if (tipo === '1' && doc.length !== 8) {
      msg('El DNI debe tener 8 dígitos.', false);
      return;
    }
    if (tipo === '6' && doc.length !== 11) {
      msg('El RUC debe tener 11 dígitos.', false);
      return;
    }
    var fd = new FormData();
    fd.append('action', 'guardar_cliente_rapido');
    fd.append('dni_ruc', doc);
    fd.append('nombres_razon', nombre);
    fd.append('email', document.getElementById('mc-email').value.trim());
    fd.append('celular', document.getElementById('mc-celular').value.trim());
    fd.append('direccion', document.getElementById('mc-dir').value.trim());
    var btn = document.getElementById('modal-cliente-guardar');
    btn.disabled = true;
    try {
      var res = await fetchJSON(API, { method: 'POST', body: fd });
      msg(res.msg || (res.ok ? 'Cliente guardado' : 'Error'), !!res.ok);
      if (res.ok && res.data) {
        aplicarCliente(res.data, tipo);
        closeClienteModal();
      }
    } catch (e) {
      msg(e.message, false);
    } finally {
      btn.disabled = false;
    }
  });

  document.getElementById('btn-agregar-item').addEventListener('click', openItemModal);
  document.getElementById('modal-item-close').addEventListener('click', closeItemModal);
  document.getElementById('modal-item-cancel').addEventListener('click', closeItemModal);
  document.getElementById('item-q').addEventListener('input', function () {
    clearTimeout(productSearchTimer);
    var q = this.value.trim();
    productSearchTimer = setTimeout(function () { buscarProductos(q); }, 250);
  });

  document.getElementById('modal-item-add').addEventListener('click', function () {
    var desc = document.getElementById('item-desc').value.trim();
    var idProd = document.getElementById('item-id-producto').value;
    if (!desc || !idProd) {
      msg('Seleccione un producto del catálogo.', false);
      return;
    }
    var cant = Number(document.getElementById('item-cant').value);
    var precio = Number(document.getElementById('item-precio').value);
    if (!(cant > 0)) {
      msg('Cantidad inválida.', false);
      return;
    }
    items.push({
      id_producto: Number(idProd),
      codigo_interno: document.getElementById('item-codigo').value,
      descripcion: desc,
      unidad_medida: document.getElementById('item-unidad').value || 'NIU',
      cantidad: cant,
      precio_unitario: precio,
      codigo_tipo_afectacion_igv: document.getElementById('item-afect').value,
    });
    renderItems();
    closeItemModal();
  });

  document.querySelector('#tabla-items tbody').addEventListener('click', function (ev) {
    var btn = ev.target.closest('.btn-rm-item');
    if (!btn) return;
    items.splice(Number(btn.dataset.idx), 1);
    renderItems();
  });

  document.addEventListener('keydown', function (ev) {
    if (ev.key === 'F2' && document.getElementById('panel-form').style.display !== 'none') {
      ev.preventDefault();
      openItemModal();
    }
  });

  document.getElementById('form-venta').addEventListener('submit', async function (ev) {
    ev.preventDefault();
    if (!items.length) {
      msg('Agregue al menos un producto.', false);
      return;
    }
    var serieSel = document.getElementById('v-serie');
    if (!serieSel.value || serieSel.disabled) {
      msg('Seleccione una serie válida para este establecimiento.', false);
      return;
    }
    var tipoSel = document.getElementById('v-tipo');
    if (!tipoSel.value || tipoSel.disabled) {
      msg('Seleccione un tipo de comprobante con series en este establecimiento.', false);
      return;
    }
    if (!document.getElementById('v-cli-num').value.trim() || !document.getElementById('v-cli-razon').value.trim()) {
      msg('Seleccione un cliente o créelo con el botón +.', false);
      return;
    }
    var tipoVenta = document.getElementById('v-tipo').value;
    if (tiposPermitidos().indexOf(tipoVenta) === -1) {
      msg(
        ambito === 'interna'
          ? 'En esta pestaña solo puede emitir notas de venta.'
          : 'En esta pestaña solo puede emitir boletas o facturas.',
        false
      );
      return;
    }
    var fd = new FormData(document.getElementById('form-venta'));
    fd.set('action', 'guardar');
    fd.set('items', JSON.stringify(items));
    var btn = document.getElementById('btn-guardar-venta');
    btn.disabled = true;
    try {
      var res = await fetchJSON(API, { method: 'POST', body: fd });
      msg(res.msg || (res.ok ? 'Guardado' : 'Error'), !!res.ok);
      if (res.ok) {
        showListado();
        document.getElementById('panel-listado').scrollIntoView({ behavior: 'smooth', block: 'start' });
        cargarListado(1);
      }
    } catch (e) {
      msg(e.message, false);
    } finally {
      btn.disabled = false;
    }
  });

  // Init filters toggle if present
  if (typeof AdminFilters !== 'undefined' && AdminFilters.init) {
    try { AdminFilters.init(); } catch (e) { /* ignore */ }
  }

  aplicarAmbitoUI();
  cargarListado(1);
})();
